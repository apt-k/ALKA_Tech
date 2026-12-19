<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenawaranController extends Controller
{
    public function setujuiPenawaran($id_pesanan)
    {
        [$pesanan, $tawar] = $this->ambilPenawaranAktif($id_pesanan);

        if (! $tawar) {
            return $this->tidakBisa($id_pesanan);
        }

        DB::transaction(function () use ($pesanan, $tawar) {
            $tawar->update(['status_penawaran' => 'Disetujui']);

            $pesanan->update([
                'total_harga' => $tawar->harga_final,
                'status_pesanan' => 'Menunggu Pembayaran',
            ]);

            if ($pesanan->kustomisasi) {
                DetailPesanan::updateOrCreate(
                    ['id_pesanan' => $pesanan->id_pesanan],
                    [
                        'id_produk' => $pesanan->kustomisasi->id_produk,
                        'jumlah' => 1,
                        'harga_satuan' => $tawar->harga_final,
                    ]
                );
            }
        });

        return redirect()->route('riwayat.detail', $id_pesanan)
            ->with('success', 'Penawaran disetujui. Silakan lanjutkan ke pembayaran.');
    }

    public function tolakPenawaran($id_pesanan)
    {
        [$pesanan, $tawar] = $this->ambilPenawaranAktif($id_pesanan);

        if (! $tawar) {
            return $this->tidakBisa($id_pesanan);
        }

        DB::transaction(function () use ($pesanan, $tawar) {
            $tawar->update(['status_penawaran' => 'Ditolak']);
            $pesanan->update(['status_pesanan' => 'Dibatalkan']);
        });

        return redirect()->route('riwayat.index')
            ->with('success', 'Penawaran ditolak. Pesanan dibatalkan.');
    }

    public function tawarPenawaran(Request $request, $id_pesanan)
    {
        [$pesanan, $tawar] = $this->ambilPenawaranAktif($id_pesanan);

        if (! $tawar) {
            return $this->tidakBisa($id_pesanan);
        }

        $data = $request->validate([
            'harga_tawar' => ['required', 'numeric', 'gt:0'],
        ], [
            'harga_tawar.required' => 'harga tawar harus diisi dengan angka lebih dari 0',
            'harga_tawar.numeric' => 'harga tawar harus diisi dengan angka lebih dari 0',
            'harga_tawar.gt' => 'harga tawar harus diisi dengan angka lebih dari 0',
        ]);

        DB::transaction(function () use ($pesanan, $tawar, $data) {
            $tawar->update([
                'harga_tawar' => $data['harga_tawar'],
                'status_penawaran' => 'Ditawar',
            ]);
            $pesanan->update(['status_pesanan' => 'Negosiasi']);
        });

        return redirect()->route('riwayat.detail', $id_pesanan)
            ->with('success', 'Tawaran Anda terkirim. Admin akan meninjau tawaran Anda.');
    }

    // Pesanan harus milik pelanggan yang login, berjenis kustom, dan penawaran terbarunya masih menunggu tanggapan
    private function ambilPenawaranAktif($id_pesanan): array
    {
        $pesanan = Pesanan::with(['penawaran', 'kustomisasi'])
            ->where('id_pesanan', $id_pesanan)
            ->where('id_customer', Auth::guard('customer')->id())
            ->where('jenis_pesanan', 'Kustom')
            ->firstOrFail();

        $tawar = $pesanan->penawaran->sortByDesc('id_penawaran')->first();

        $aktif = $pesanan->status_pesanan === 'Penawaran Dikirim'
            && $tawar
            && $tawar->status_penawaran === 'Penawaran Dikirim';

        return [$pesanan, $aktif ? $tawar : null];
    }

    private function tidakBisa($id_pesanan)
    {
        return redirect()->route('riwayat.detail', $id_pesanan)
            ->with('error', 'Penawaran ini sudah tidak dapat ditanggapi.');
    }
}
