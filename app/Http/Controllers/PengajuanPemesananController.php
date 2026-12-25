<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use App\Models\Transaksi;
use App\Service\OngkirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;

class PengajuanPemesananController extends Controller
{

    // Menampilkan halaman pengajuan pemesanan
    public function index()
    {
        $customer = Auth::guard('customer')->user();

        $items = Keranjang::with('produk')
            ->where(
                'id_customer',
                $customer->id_customer
            )
            ->orderBy('id_keranjang')
            ->get()
            ->filter(fn ($item) => $item->produk)
            ->values();

        if ($items->isEmpty()) {
            return redirect()
                ->route('keranjang.index')
                ->with(
                    'error',
                    'Keranjang kamu masih kosong.'
                );
        }

        $totalUnit = $items->sum('jumlah');

        $subtotal = (int) $items->sum(
            function ($item) {
                return (int) round(
                    (float) $item->produk->harga
                ) * (int) $item->jumlah;
            }
        );

        // Ongkir belum diketahui sebelum lokasi dihitung
        $ongkir = null;
        $totalPembayaran = null;

        return view(
            'pengajuan-pemesanan.index',
            compact(
                'customer',
                'items',
                'totalUnit',
                'subtotal',
                'ongkir',
                'totalPembayaran'
            )
        );
    }


    // Memproses pengajuan dan membuat transaksi Midtrans
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_penerima' => [
                'required',
                'string',
                'max:100',
            ],

            'no_hp' => [
                'required',
                'string',
                'max:20',
            ],

            ...OngkirService::aturanAlamat(
                2000,
                true
            ),
        ]);

        $serverKey = config('services.midtrans.server_key');
        $clientKey = config('services.midtrans.client_key');
        $isProduction = config('services.midtrans.is_production', false);

        // Pastikan konfigurasi Midtrans sudah tersedia
        if (empty($serverKey) || empty($clientKey)) {
            return redirect()
                ->route('pengajuan.index')
                ->withInput()
                ->with('error', 'Konfigurasi Midtrans belum lengkap. Periksa Server Key dan Client Key.');
        }

        $customer = Auth::guard('customer')->user();

        // Mengambil ongkos kirim berdasarkan
        // alamat dan lokasi hasil pencarian
        $ongkirService = app(OngkirService::class);

        $estimasi = $ongkirService->ambilEstimasi(
            (string) $customer->id_customer,
            $data
        );

        $ongkir = (int) $estimasi['ongkir'];

        // Menggabungkan alamat lengkap, wilayah,
        // kode pos dan lokasi pengiriman
        $alamatPesanan = $ongkirService->alamatLengkap(
            $data,
            $estimasi
        );

        // Konfigurasi Midtrans
        Config::$serverKey = $serverKey;
        Config::$isProduction = $isProduction;
        Config::$isSanitized = true;
        Config::$is3ds = true;

        try {

            $hasil = DB::transaction(function () use (
                $data,
                $customer,
                $clientKey,
                $isProduction,
                $ongkir,
                $alamatPesanan
            ) {

                // Ambil ulang data keranjang dari database
                $items = Keranjang::with('produk')
                    ->where('id_customer', $customer->id_customer)
                    ->lockForUpdate()
                    ->get()
                    ->filter(fn ($item) => $item->produk)
                    ->values();

                if ($items->isEmpty()) {
                    throw new \RuntimeException('Keranjang sudah kosong.');
                }

                $subtotal = (int) $items->sum(function ($item) {
                    return (int) round((float) $item->produk->harga)
                        * (int) $item->jumlah;
                });

                $total = $subtotal + $ongkir;

                // Membuat data pesanan
                $pesanan = Pesanan::create([
                    'id_customer' => $customer->id_customer,
                    'id_kustomisasi' => null,
                    'id_admin' => null,
                    'tanggal_pesanan' => now(),
                    'jenis_pesanan' => 'Standar',
                    'status_pesanan' => 'Menunggu Pembayaran',

                    'total_harga' => $subtotal,
                    'ongkir' => $ongkir,

                    'nama_penerima' => $data['nama_penerima'],
                    'no_hp' => $data['no_hp'],
                    'alamat' => $alamatPesanan,
                ]);

                $itemDetails = [];

                // Menyimpan detail setiap produk
                foreach ($items as $item) {

                    $produk = $item->produk;
                    $harga = (int) round((float) $produk->harga);
                    $jumlah = (int) $item->jumlah;

                    DetailPesanan::create([
                        'id_pesanan' => $pesanan->id_pesanan,
                        'id_produk' => $produk->id_produk,
                        'jumlah' => $jumlah,
                        'harga_satuan' => $harga,
                    ]);

                    $itemDetails[] = [
                        'id' => (string) $produk->id_produk,
                        'price' => $harga,
                        'quantity' => $jumlah,
                        'name' => mb_substr($produk->nama_produk, 0, 50),
                    ];
                }

                // Menambahkan ongkos kirim ke rincian Midtrans
                $itemDetails[] = [
                    'id' => 'ONGKIR',
                    'price' => $ongkir,
                    'quantity' => 1,
                    'name' => 'Ongkos Kirim Standar',
                ];

                // Membuat ID transaksi unik
                $orderId = 'ALKA-'
                    . now()->format('YmdHis')
                    . '-'
                    . $pesanan->id_pesanan;

                // Data yang dikirim ke Midtrans
                $params = [

                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $total,
                    ],

                    'item_details' => $itemDetails,

                    'customer_details' => [
                        'first_name' => $data['nama_penerima'],
                        'email' => $customer->email,
                        'phone' => $data['no_hp'],

                        'shipping_address' => [
                            'first_name' => $data['nama_penerima'],
                            'phone' => $data['no_hp'],
                            'address' => $data['alamat'],
                            'country_code' => 'IDN',
                        ],
                    ],
                ];

                // Meminta Snap Token dari Midtrans
                $snapToken = Snap::getSnapToken($params);

                // Menyimpan transaksi ke database
                Transaksi::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'order_id_midtrans' => $orderId,
                    'metode_pembayaran' => null,
                    'jumlah_bayar' => $total,
                    'status_pembayaran' => 'pending',
                    'tanggal_transaksi' => now(),
                ]);

                // Keranjang dikosongkan setelah token berhasil dibuat
                Keranjang::where(
                    'id_customer',
                    $customer->id_customer
                )->delete();

                return [
                    'pesanan' => $pesanan,
                    'snapToken' => $snapToken,
                    'clientKey' => $clientKey,
                    'snapJsUrl' => $isProduction
                        ? 'https://app.midtrans.com/snap/snap.js'
                        : 'https://app.sandbox.midtrans.com/snap/snap.js',
                ];
            });

            return view(
                'pengajuan-pemesanan.midtrans',
                $hasil
            );

        } catch (\Throwable $e) {

            report($e);

            return redirect()
                ->route('pengajuan.index')
                ->withInput()
                ->with('error', 'Pengajuan belum berhasil diproses. Periksa konfigurasi Midtrans atau coba kembali.');
        }
    }


    // Menerima notifikasi status pembayaran dari Midtrans
    public function notification(Request $request)
    {
        $serverKey = config('services.midtrans.server_key');

        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount');
        $signature = (string) $request->input('signature_key');

        $expectedSignature = hash(
            'sha512',
            $orderId . $statusCode . $grossAmount . $serverKey
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'message' => 'Signature tidak valid.',
            ], 403);
        }

        $transaksi = Transaksi::where(
            'order_id_midtrans',
            $orderId
        )->first();

        if (! $transaksi) {
            return response()->json([
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $status = $request->input('transaction_status');

        $fraudStatus = strtolower(
            (string) $request->input('fraud_status', '')
        );

        DB::transaction(function () use (
            $transaksi,
            $request,
            $status,
            $fraudStatus
        ) {

            // Mengambil status transaksi terbaru dari database
            $transaksi = Transaksi::whereKey(
                $transaksi->id_transaksi
            )
                ->lockForUpdate()
                ->first();

            if (! $transaksi) {
                return;
            }

            // Mencegah transaksi settlement tertimpa
            // oleh notifikasi pembayaran lama.
            if (
                $transaksi->status_pembayaran === 'settlement'
                && in_array(
                    $status,
                    ['pending', 'expire', 'cancel', 'deny', 'failure'],
                    true
                )
            ) {
                return;
            }

            // Memperbarui status transaksi pembayaran
            $transaksi->update([
                'metode_pembayaran' => $request->input('payment_type'),
                'status_pembayaran' => $status,
            ]);

            // Mengubah status pesanan hanya jika pembayaran berhasil
            if (
                in_array($status, ['settlement', 'capture'])
                && ($fraudStatus === '' || $fraudStatus === 'accept')
            ) {

                Pesanan::where(
                    'id_pesanan',
                    $transaksi->id_pesanan
                )
                    ->where(
                        'status_pesanan',
                        'Menunggu Pembayaran'
                    )
                    ->update([
                        'status_pesanan' => 'Sudah Dibayar',
                    ]);
            }

            // Jika pembayaran pending, gagal, dibatalkan oleh Midtrans,
            // atau kedaluwarsa, status pesanan tidak diubah.
            // Pelanggan tetap dapat melakukan pembayaran kembali.
        });

        return response()->json([
            'message' => 'Notifikasi berhasil diproses.',
        ]);
    }
}