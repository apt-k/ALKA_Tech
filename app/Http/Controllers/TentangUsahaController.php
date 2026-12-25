<?php

namespace App\Http\Controllers;

use App\Models\TentangUsaha;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class TentangUsahaController extends Controller
{
    // Menampilkan halaman tentang usaha kepada pengguna
    public function tampilTentangUsaha()
    {
        $usaha = null;
        $pesanError = null;

        try {
            // Mengambil profil usaha yang sama dengan halaman admin
            $usaha = TentangUsaha::query()
                ->select([
                    'nama_usaha',
                    'sejarah',
                    'visi',
                    'alamat',
                    'no_telepon',
                    'email',
                    'link_maps'
                ])
                ->orderBy('id_usaha')
                ->first();

            if (!$usaha) {
                $pesanError = 'Informasi usaha belum tersedia.';
            }

        } catch (\Throwable $e) {

            report($e);

            $pesanError = 'Data usaha gagal dimuat.';
        }

        // Mengambil informasi tambahan dari file JSON admin
        $tambahan = $this->ambilDataTambahan();

        // Mengambil logo yang telah diunggah admin
        $logoUsaha = $this->ambilGambar('logo')
            ?? asset('images/logo.png');

        // Mengambil foto workshop yang telah diunggah admin
        $fotoWorkshop = $this->ambilGambar('workshop')
            ?? (
                file_exists(public_path('images/workshop.jpg'))
                ? asset('images/workshop.jpg')
                : null
            );

        // Mengolah nomor telepon
        $nomorTelepon = $this->normalisasiTelepon(
            $usaha?->no_telepon
        );

        // Mengolah nomor WhatsApp
        $nomorWhatsapp = $this->normalisasiTelepon(
            $tambahan['whatsapp'] ?? null
        );

        $linkWhatsapp = null;

        if ($nomorWhatsapp) {

            // Mengubah nomor 08 menjadi format internasional 628
            if (str_starts_with($nomorWhatsapp, '0')) {
                $nomorWhatsapp = '62'
                    . substr($nomorWhatsapp, 1);
            }

            $nomorWhatsapp = ltrim($nomorWhatsapp, '+');

            if (preg_match(
                '/^[1-9][0-9]{9,14}$/',
                $nomorWhatsapp
            )) {

                $linkWhatsapp = 'https://wa.me/'
                    . $nomorWhatsapp;

            }
        }

        // Mengolah email
        $emailUsaha = filter_var(
            $usaha?->email,
            FILTER_VALIDATE_EMAIL
        ) ?: null;

        $emailProyek = filter_var(
            $tambahan['email_proyek'] ?? null,
            FILTER_VALIDATE_EMAIL
        ) ?: null;

        // Mengambil koordinat workshop
        $latitude = $tambahan['latitude'] ?? null;
        $longitude = $tambahan['longitude'] ?? null;

        $lokasi = null;

        if (
            is_numeric($latitude)
            && is_numeric($longitude)
            && $latitude >= -90
            && $latitude <= 90
            && $longitude >= -180
            && $longitude <= 180
        ) {

            $lokasi = $latitude . ',' . $longitude;

        } elseif (!empty($usaha?->alamat)) {

            $lokasi = $usaha->alamat;

        }

        // Membuat link Google Maps
        $linkMaps = $this->validMapsUrl(
            $usaha?->link_maps
        ) ? $usaha->link_maps : null;

        $mapEmbed = null;

        if ($lokasi) {

            $mapEmbed = 'https://maps.google.com/maps?q='
                . rawurlencode($lokasi)
                . '&output=embed';

            if (!$linkMaps) {

                $linkMaps = 'https://www.google.com/maps/search/'
                    . '?api=1&query='
                    . rawurlencode($lokasi);

            }
        }

        // Mengolah misi perusahaan menjadi beberapa butir
        $misi = [];

        if (!empty($tambahan['misi'])) {

            $barisMisi = preg_split(
                '/\R/u',
                $tambahan['misi']
            ) ?: [];

            foreach ($barisMisi as $baris) {

                $baris = trim($baris);

                // Menghilangkan nomor atau tanda bullet yang sudah ada
                $baris = preg_replace(
                    '/^(?:\d+[.)]\s*|[-•]\s*)/u',
                    '',
                    $baris
                );

                if ($baris !== '') {
                    $misi[] = $baris;
                }
            }
        }

        return view('tentang_usaha', compact(
            'usaha',
            'tambahan',
            'logoUsaha',
            'fotoWorkshop',
            'nomorTelepon',
            'linkWhatsapp',
            'emailUsaha',
            'emailProyek',
            'linkMaps',
            'mapEmbed',
            'misi',
            'pesanError'
        ));
    }

    // Mengambil data tambahan yang dikelola admin
    private function ambilDataTambahan(): array
    {
        $disk = Storage::disk('local');

        $path = 'tentang-usaha/informasi.json';

        try {

            if (!$disk->exists($path)) {
                return [];
            }

            $data = json_decode(
                $disk->get($path),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (!is_array($data)) {
                return [];
            }

            // Hanya mengambil informasi yang diperlukan pengguna
            return Arr::only($data, [
                'kategori_usaha',
                'deskripsi',
                'misi',
                'tahun_berdiri',
                'legalitas_entitas',
                'kapasitas_fabrikasi',
                'jadwal_fabrikasi',
                'whatsapp',
                'email_proyek',
                'latitude',
                'longitude'
            ]);

        } catch (\Throwable $e) {

            report($e);

            return [];
        }
    }

    // Mengambil gambar yang diunggah melalui admin
    private function ambilGambar(string $nama): ?string
    {
        $disk = Storage::disk('public');

        try {

            foreach (['jpg', 'png', 'webp'] as $extension) {

                $path = 'tentang-usaha/'
                    . $nama . '.' . $extension;

                if ($disk->exists($path)) {

                    return asset('storage/' . $path)
                        . '?v=' . $disk->lastModified($path);
                }
            }

        } catch (\Throwable $e) {

            report($e);

        }

        return null;
    }

    // Membersihkan format nomor telepon
    private function normalisasiTelepon(
        ?string $nomor
    ): ?string
    {
        if (!$nomor) {
            return null;
        }

        $nomor = preg_replace(
            '/[\s().-]/',
            '',
            $nomor
        );

        if (!preg_match(
            '/^\+?[0-9]{10,15}$/',
            $nomor
        )) {
            return null;
        }

        return $nomor;
    }

    // Memastikan tautan berasal dari Google Maps
    private function validMapsUrl(?string $url): bool
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (
            ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
        ) {
            return false;
        }

        return in_array($host, [
            'maps.app.goo.gl',
            'maps.google.com',
            'maps.google.co.id'
        ], true)

        || (
            in_array($host, [
                'google.com',
                'www.google.com',
                'google.co.id',
                'www.google.co.id'
            ], true)
            && (
                $path === '/maps'
                || str_starts_with($path, '/maps/')
            )
        )

        || (
            $host === 'goo.gl'
            && str_starts_with($path, '/maps/')
        );
    }
}