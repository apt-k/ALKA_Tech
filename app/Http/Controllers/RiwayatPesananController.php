<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Auth;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class RiwayatPesananController extends Controller
{
    public function tampilRiwayat(Request $request)
    {
        $semua = Pesanan::ambilRiwayatPesanan(Auth::guard('customer')->id());

        $saringan = [
            'semua' => [
                'label' => 'Semua Pesanan',
                'cocok' => fn ($p) => true,
            ],
            'menunggu-pembayaran' => [
                'label' => 'Menunggu Pembayaran',
                'cocok' => fn ($p) => $p->status_pesanan === 'Menunggu Pembayaran',
            ],
            'kustom-negosiasi' => [
                'label' => 'Kustom Dalam Negosiasi',
                'cocok' => fn ($p) => $p->jenis_pesanan === 'Kustom'
                    && in_array($p->status_pesanan, ['Menunggu Penawaran', 'Penawaran Dikirim', 'Negosiasi']),
            ],
            'selesai' => [
                'label' => 'Selesai',
                'cocok' => fn ($p) => $p->status_pesanan === 'Selesai',
            ],
        ];

        $tabs = [];
        foreach ($saringan as $kunci => $s) {
            $tabs[$kunci] = ['label' => $s['label'], 'jumlah' => $semua->filter($s['cocok'])->count()];
        }

        $tabAktif = array_key_exists((string) $request->status, $saringan) ? $request->status : 'semua';

        if ($semua->isEmpty()) {
            return view('riwayat_pesanan', [
                'tabs' => $tabs,
                'tabAktif' => $tabAktif,
                'pesan_error' => 'belum ada riwayat pesanan',
            ]);
        }

        return view('riwayat_pesanan', [
            'orders' => $semua->filter($saringan[$tabAktif]['cocok'])->values(),
            'tabs' => $tabs,
            'tabAktif' => $tabAktif,
        ]);
    }

    public function tampilDetailKustom($id_pesanan)
    {
        $order = Pesanan::ambilDetailPesanan($id_pesanan, Auth::guard('customer')->id());

        if (! $order || $order->jenis_pesanan !== 'Kustom') {
            return response()->view('detail_penawaran', ['pesan_error' => 'pesanan kustom tidak ditemukan'], 404);
        }

        return view('detail_penawaran', ['order' => $order]);
    }

    public function tampilDetailStandar($id_pesanan)
    {
        $order = Pesanan::ambilDetailPesanan($id_pesanan, Auth::guard('customer')->id());

        if (! $order || $order->jenis_pesanan !== 'Standar') {
            return response()->view('detail_pesanan', ['pesan_error' => 'pesanan tidak ditemukan'], 404);
        }

        return view('detail_pesanan', ['order' => $order]);
    }

    // ===== Pembayaran Midtrans =====

    public function lanjutPembayaran($id_pesanan)
    {
        $customer = Auth::guard('customer')->user();

        $pesanan = Pesanan::where('id_pesanan', $id_pesanan)
            ->where('id_customer', $customer->id_customer)
            ->first();

        if (! $pesanan) {
            abort(404);
        }

        // Hanya pesanan yang menunggu pembayaran dan sudah punya harga
        if ($pesanan->status_pesanan !== 'Menunggu Pembayaran' || $pesanan->total_harga === null) {
            return redirect()->route('riwayat.index')
                ->with('error', 'Pesanan ini tidak dapat dibayar saat ini.');
        }

        $konfig = $this->konfigMidtrans();
        $this->aturMidtrans($konfig);

        $jumlah = (int) round((float) $pesanan->total_harga + (float) $pesanan->ongkir);
        $orderId = 'ALKA-' . $pesanan->id_pesanan . '-' . time();

        try {
            $snapToken = Snap::getSnapToken([
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $jumlah,
                ],
                'customer_details' => [
                    'first_name' => $pesanan->nama_penerima,
                    'email' => $customer->email,
                    'phone' => $pesanan->no_hp,
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('riwayat.index')
                ->with('error', 'Gagal menghubungi Midtrans. Periksa konfigurasi atau coba lagi.');
        }

        // Satu pesanan boleh punya beberapa transaksi (bayar ulang)
        Transaksi::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'order_id_midtrans' => $orderId,
            'jumlah_bayar' => $jumlah,
            'status_pembayaran' => 'pending',
            'tanggal_transaksi' => now(),
        ]);

        return view('pengajuan-pemesanan.midtrans', [
            'pesanan' => $pesanan,
            'snapToken' => $snapToken,
            'clientKey' => $konfig['client_key'],
            'snapJsUrl' => $konfig['is_production']
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
        ]);
    }

    // Menyamakan status dengan Midtrans (berguna di localhost, karena webhook tidak bisa menjangkau komputer lokal)
    public function sinkronPembayaran($id_pesanan)
    {
        $pesanan = Pesanan::where('id_pesanan', $id_pesanan)
            ->where('id_customer', Auth::guard('customer')->id())
            ->firstOrFail();

        $transaksi = Transaksi::where('id_pesanan', $pesanan->id_pesanan)
            ->orderByDesc('id_transaksi')
            ->first();

        if ($transaksi) {
            $this->aturMidtrans($this->konfigMidtrans());

            try {
                $status = (object) Transaction::status($transaksi->order_id_midtrans);
                $trx = $status->transaction_status ?? $transaksi->status_pembayaran;

                $transaksi->update([
                    'status_pembayaran' => $trx,
                    'metode_pembayaran' => $status->payment_type ?? $transaksi->metode_pembayaran,
                ]);

                $lunas = $trx === 'settlement'
                    || ($trx === 'capture' && ($status->fraud_status ?? 'accept') === 'accept');

                if ($lunas && $pesanan->status_pesanan === 'Menunggu Pembayaran') {
                    $pesanan->update(['status_pesanan' => 'Sudah Dibayar']);
                }
            } catch (\Throwable $e) {
                report($e); // transaksi belum tercatat di Midtrans: abaikan
            }
        }

        return response()->json(['status' => $pesanan->fresh()->status_pesanan]);
    }

    private function konfigMidtrans(): array
    {
        // Sesuaikan dengan tempat partner menyimpan kunci Midtrans
        $sumber = config('midtrans') ?? config('services.midtrans') ?? [];

        return [
            'server_key' => $sumber['server_key'] ?? env('MIDTRANS_SERVER_KEY'),
            'client_key' => $sumber['client_key'] ?? env('MIDTRANS_CLIENT_KEY'),
            'is_production' => filter_var(
                $sumber['is_production'] ?? env('MIDTRANS_IS_PRODUCTION', false),
                FILTER_VALIDATE_BOOLEAN
            ),
        ];
    }

    private function aturMidtrans(array $konfig): void
    {
        Config::$serverKey = $konfig['server_key'];
        Config::$isProduction = $konfig['is_production'];
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}
