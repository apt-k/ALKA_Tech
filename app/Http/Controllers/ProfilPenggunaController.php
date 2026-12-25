<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfilPenggunaController extends Controller
{
    // Menampilkan halaman profil pengguna
    public function tampilProfil(Request $request)
    {
        $customer = $request->user('customer');

        // Mengambil dua pesanan terakhir milik pelanggan
        $riwayatPesanan = $customer->pesanan()
            ->with([
                'kustomisasi.produk',
                'detailPesanan.produk'
            ])
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id_pesanan')
            ->limit(2)
            ->get();

        // Menghitung jumlah pesanan yang masih aktif
        $jumlahPesananAktif = $customer->pesanan()
            ->whereNotIn('status_pesanan', [
                'Selesai',
                'Dibatalkan'
            ])
            ->count();

        return view('profil.index', compact(
            'customer',
            'riwayatPesanan',
            'jumlahPesananAktif'
        ));
    }

    // Mengubah data profil pengguna
    public function ubahProfil(Request $request)
    {
        $customer = $request->user('customer');

        // Validasi data sesuai ketentuan SRS
        $data = $request->validate([

            'nama_customer' => [
                'required',
                'string',
                'max:100'
            ],

            'no_hp' => [
                'nullable',
                'string',
                'regex:/^\+?[0-9]{10,15}$/'
            ],

            'provinsi' => [
                'nullable',
                'string',
                'max:100'
            ],

            'kabupaten' => [
                'nullable',
                'string',
                'max:100'
            ],

            'kecamatan' => [
                'nullable',
                'string',
                'max:100'
            ],

            'kelurahan' => [
                'nullable',
                'string',
                'max:100'
            ],

            'kode_pos' => [
                'nullable',
                'string',
                'regex:/^[0-9]{5}$/'
            ],

            'lokasi_umum' => [
                'nullable',
                'string',
                'max:150'
            ],

            'alamat' => [
                'nullable',
                'string',
                'max:255'
            ],

        ], [

            'nama_customer.required' =>
                'Nama lengkap wajib diisi.',

            'nama_customer.string' =>
                'Nama lengkap tidak valid.',

            'nama_customer.max' =>
                'Nama lengkap maksimal 100 karakter.',

            'no_hp.regex' =>
                'Nomor telepon harus terdiri dari 10–15 digit angka dan boleh diawali tanda +.',

            'provinsi.max' =>
                'Nama provinsi maksimal 100 karakter.',

            'kabupaten.max' =>
                'Nama kabupaten atau kota maksimal 100 karakter.',

            'kecamatan.max' =>
                'Nama kecamatan maksimal 100 karakter.',

            'kelurahan.max' =>
                'Nama kelurahan atau desa maksimal 100 karakter.',

            'kode_pos.regex' =>
                'Kode pos harus terdiri dari 5 digit angka.',

            'lokasi_umum.max' =>
                'Nama jalan atau lokasi umum maksimal 150 karakter.',

            'alamat.string' =>
                'Alamat tidak valid.',

            'alamat.max' =>
                'Alamat maksimal 255 karakter.',

        ]);


        // Daftar bagian alamat
        $daftarWilayah = [

            'provinsi' => 'Provinsi',

            'kabupaten' => 'Kabupaten / Kota',

            'kecamatan' => 'Kecamatan',

            'kelurahan' => 'Kelurahan / Desa',

            'kode_pos' => 'Kode Pos',

            'lokasi_umum' => 'Nama Jalan / Lokasi Umum',

        ];


        // Membersihkan input alamat
        $alamatDetail = trim(
            (string) ($data['alamat'] ?? '')
        );

        $data['alamat'] = $alamatDetail;

        $wilayahTerisi = false;

        foreach ($daftarWilayah as $field => $label) {

            $data[$field] = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    (string) ($data[$field] ?? '')
                ) ?? ''
            );

            if ($data[$field] !== '') {
                $wilayahTerisi = true;
            }

        }


        // Jika seluruh alamat dikosongkan
        if (!$wilayahTerisi && $alamatDetail === '') {

            $alamatLengkap = null;

        }

        // Mempertahankan alamat pelanggan lama
        // yang belum menggunakan format terstruktur
        elseif (
            !$wilayahTerisi
            && $alamatDetail === trim(
                (string) $customer->alamat
            )
        ) {

            $alamatLengkap = $alamatDetail;

        }

        // Jika pelanggan mengisi atau mengubah alamat
        else {

            $pesanError = [];

            foreach ($daftarWilayah as $field => $label) {

                if ($data[$field] === '') {

                    $pesanError[$field] =
                        $label . ' wajib dilengkapi.';

                }

            }

            if ($alamatDetail === '') {

                $pesanError['alamat'] =
                    'Alamat lengkap wajib dilengkapi.';

            }

            // Menampilkan validasi jika alamat belum lengkap
            if (!empty($pesanError)) {

                throw ValidationException::withMessages(
                    $pesanError
                );

            }

            // Menggabungkan alamat melalui model Customer
            $alamatLengkap = Customer::gabungkanAlamat(
                $data
            );

        }


        // Memastikan total panjang alamat sesuai SRS
        if (
            $alamatLengkap !== null
            && mb_strlen($alamatLengkap) > 255
        ) {

            throw ValidationException::withMessages([

                'alamat' =>
                    'Total informasi alamat maksimal 255 karakter. Silakan persingkat alamat atau nama lokasi.',

            ]);

        }


        // Memperbarui data pelanggan
        $customer->update([

            'nama_customer' => $data['nama_customer'],

            'no_hp' => $data['no_hp'] ?? null,

            'alamat' => $alamatLengkap,

        ]);


        // Menampilkan kembali profil terbaru
        return redirect()
            ->route('profil.index')
            ->with(
                'success',
                'Profil berhasil diperbarui.'
            );
    }
}