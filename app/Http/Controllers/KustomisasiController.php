<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Kustomisasi;
use App\Models\Pesanan;
use App\Service\OngkirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KustomisasiController extends Controller
{
    // Menampilkan halaman kustomisasi produk
    public function create($id)
    {
        $produk = Produk::with('kategori')->findOrFail($id);

        $customer = Auth::guard('customer')->user();

        return view('kustomisasi.create', compact(
            'produk',
            'customer'
        ));
    }

    // Menyimpan pengajuan kustomisasi
    public function store(Request $request, $id)
    {
        $produk = Produk::findOrFail($id);

        $data = $request->validate([
            'nama_penerima' => [
                'required',
                'string',
                'max:100'
            ],

            'no_hp' => [
                'required',
                'string',
                'max:20'
            ],

            // Validasi alamat dan titik pengiriman
            ...OngkirService::aturanAlamat(
                1000,
                true
            ),

            'opsi_ukuran' => [
                'required',
                'in:120 x 50 x 180 cm,150 x 50 x 200 cm,custom'
            ],

            'ukuran_custom' => [
                'nullable',
                'required_if:opsi_ukuran,custom',
                'string',
                'max:100'
            ],

            'model' => [
                'required',
                'in:Pintu Geser,Pintu Kaca Buka,Pintu Lipat'
            ],

            'warna' => [
                'required',
                'in:Silver,Hitam Doff,Dark Bronze'
            ],

            'keterangan' => [
                'nullable',
                'string',
                'max:2000'
            ],
        ]);

        $customerId = Auth::guard('customer')->id();

        // Menentukan ukuran yang akan disimpan
        $ukuran = $data['opsi_ukuran'] === 'custom'
            ? trim($data['ukuran_custom'])
            : $data['opsi_ukuran'];

        // Mengambil layanan perhitungan ongkir
        $ongkirService = app(OngkirService::class);

        // Mengambil hasil estimasi ongkir yang telah dihitung
        $estimasi = $ongkirService->ambilEstimasi(
            (string) $customerId,
            $data['alamat'],
            $data['titik_kirim']
        );

        // Mengambil nominal ongkir
        $ongkir = (int) $estimasi['ongkir'];

        // Menggabungkan alamat dengan titik lokasi pengiriman
        $alamatPesanan = $ongkirService->alamatDenganTitik(
            $data['alamat'],
            $estimasi['titik_kirim']
        );

        // Menyimpan kustomisasi dan pesanan dalam satu transaksi
        DB::transaction(function () use (
            $data,
            $produk,
            $customerId,
            $ukuran,
            $ongkir,
            $alamatPesanan
        ) {
            $kustomisasi = Kustomisasi::create([
                'id_customer' => $customerId,
                'id_produk' => $produk->id_produk,
                'ukuran' => $ukuran,
                'model' => $data['model'],
                'warna' => $data['warna'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            Pesanan::create([
                'id_customer' => $customerId,
                'id_kustomisasi' => $kustomisasi->id_kustomisasi,
                'id_admin' => null,
                'tanggal_pesanan' => now(),
                'jenis_pesanan' => 'Kustom',
                'status_pesanan' => 'Menunggu Penawaran',

                'total_harga' => null,
                'ongkir' => $ongkir,

                'nama_penerima' => $data['nama_penerima'],
                'no_hp' => $data['no_hp'],
                'alamat' => $alamatPesanan,
            ]);
        });

        return redirect()
            ->route('kustomisasi.create', $produk->id_produk)
            ->with(
                'success',
                'Pengajuan kustomisasi berhasil dikirim. Silakan menunggu penawaran harga dari admin.'
            );
    }
}