<?php

namespace App\Service;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OngkirService
{
    private const TARIF_DASAR = 30000;
    private const JARAK_DASAR = 5000;
    private const TARIF_TAMBAHAN = 5000;
    private const INTERVAL_JARAK = 2000;

    private const SESSION_LOKASI = 'ongkir.lokasi';
    private const SESSION_ESTIMASI = 'ongkir.estimasi';

    private const FIELD_ALAMAT = [
        'provinsi',
        'kabupaten',
        'kecamatan',
        'kelurahan',
        'kode_pos',
        'lokasi_umum',
        'alamat',
    ];

    // Validasi alamat pengiriman
    public static function aturanAlamat(
        int $maksAlamat = 2000,
        bool $wajibLokasi = true
    ): array {
        $rules = [
            'provinsi' => [
                'required',
                'string',
                'max:100',
            ],

            'kabupaten' => [
                'required',
                'string',
                'max:100',
            ],

            'kecamatan' => [
                'required',
                'string',
                'max:100',
            ],

            'kelurahan' => [
                'required',
                'string',
                'max:100',
            ],

            'kode_pos' => [
                'required',
                'string',
                'regex:/^[0-9]{5}$/',
            ],

            'lokasi_umum' => [
                'required',
                'string',
                'max:150',
            ],

            'alamat' => [
                'required',
                'string',
                'max:' . $maksAlamat,
            ],
        ];

        if ($wajibLokasi) {
            $rules['titik_kirim'] = [
                'required',
                'string',
                'size:32',
            ];
        }

        return $rules;
    }

    // Menampilkan pesan kesalahan
    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages([
            'titik_kirim' => $pesan,
        ]);
    }

    // Menghitung tarif berdasarkan jarak dalam meter
    public static function tarif(int $meter): int
    {
        if ($meter < 0) {
            throw new \InvalidArgumentException(
                'Jarak tidak boleh negatif.'
            );
        }

        $jarakTambahan = max(
            0,
            $meter - self::JARAK_DASAR
        );

        $jumlahInterval = (int) ceil(
            $jarakTambahan / self::INTERVAL_JARAK
        );

        return self::TARIF_DASAR
            + (
                $jumlahInterval
                * self::TARIF_TAMBAHAN
            );
    }

    // Memastikan koordinat valid
    private function koordinat(
        $longitude,
        $latitude
    ): ?array {
        if (
            ! is_numeric($longitude)
            || ! is_numeric($latitude)
        ) {
            return null;
        }

        $longitude = (float) $longitude;
        $latitude = (float) $latitude;

        if (
            ! is_finite($longitude)
            || ! is_finite($latitude)
            || $longitude < -180
            || $longitude > 180
            || $latitude < -90
            || $latitude > 90
        ) {
            return null;
        }

        // Format OpenRouteService: longitude, latitude
        return [
            round($longitude, 6),
            round($latitude, 6),
        ];
    }

    // Mengambil koordinat toko dari profil usaha
    private function lokasiToko(): array
    {
        try {
            $disk = Storage::disk('local');

            $path = 'tentang-usaha/informasi.json';

            if (! $disk->exists($path)) {
                throw new \RuntimeException();
            }

            $data = json_decode(
                $disk->get($path),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $koordinat = $this->koordinat(
                $data['longitude'] ?? null,
                $data['latitude'] ?? null
            );

            if ($koordinat === null) {
                throw new \RuntimeException();
            }

            return $koordinat;

        } catch (\Throwable $e) {

            $this->gagal(
                'Lokasi toko belum tersedia. Silakan hubungi admin.'
            );
        }
    }

    // Mengikat hasil pencarian dengan alamat pelanggan
    private function konteks(
        string $idCustomer,
        array $data
    ): array {
        $asal = $this->lokasiToko();

        $alamat = [];

        foreach (self::FIELD_ALAMAT as $field) {
            $alamat[$field] = trim(
                (string) ($data[$field] ?? '')
            );
        }

        $identitas = hash(
            'sha256',
            json_encode([
                $idCustomer,
                $asal,
                $alamat,
            ], JSON_THROW_ON_ERROR)
        );

        return [$asal, $identitas];
    }

    // Menghubungkan Laravel dengan API HeiGIT
    private function requestApi(
        string $method,
        string $url,
        array $params
    ): array {
        $apiKey = config(
            'services.openrouteservice.key'
        );

        if (empty($apiKey)) {
            $this->gagal(
                'API key OpenRouteService belum dikonfigurasi.'
            );
        }

        try {
            $http = Http::withHeaders([
                'Authorization' => $apiKey,
            ])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(20);

            $response = $method === 'GET'
                ? $http->get($url, $params)
                : $http->post($url, $params);

        } catch (\Throwable $e) {

            $this->gagal(
                'Layanan pencarian lokasi tidak dapat dihubungi. Silakan coba kembali.'
            );
        }

        if (! $response->successful()) {

            if ($response->status() === 429) {
                $this->gagal(
                    'Batas permintaan pencarian lokasi tercapai. Silakan coba beberapa saat lagi.'
                );
            }

            if (
                in_array(
                    $response->status(),
                    [401, 403],
                    true
                )
            ) {
                $this->gagal(
                    'Layanan lokasi tidak tersedia. Periksa API key atau kuota OpenRouteService.'
                );
            }

            $this->gagal(
                'Lokasi atau rute belum ditemukan. Periksa kembali informasi pengiriman.'
            );
        }

        $hasil = $response->json();

        if (! is_array($hasil)) {
            $this->gagal(
                'Respons layanan lokasi tidak valid.'
            );
        }

        return $hasil;
    }

    // Mencari lokasi berdasarkan alamat wilayah
    public function cariLokasi(
        string $idCustomer,
        array $data
    ): array {
        [, $identitas] = $this->konteks(
            $idCustomer,
            $data
        );

        // Menggunakan hasil pencarian sebelumnya
        // apabila alamat tidak berubah
        $pencarianLama = session()->get(
            self::SESSION_LOKASI
        );

        if (
            is_array($pencarianLama)
            && ($pencarianLama['identitas'] ?? null)
                === $identitas
            && ($pencarianLama['expires_at'] ?? 0)
                > time()
        ) {
            return $this->daftarPublik(
                $pencarianLama['lokasi']
            );
        }

        // Hanya informasi lokasi umum dikirim
        // ke layanan eksternal.
        $kataKunci = implode(', ', [
            trim($data['lokasi_umum']),
            trim($data['kelurahan']),
            trim($data['kecamatan']),
            trim($data['kabupaten']),
            trim($data['provinsi']),
            trim($data['kode_pos']),
            'Indonesia',
        ]);

        $hasil = $this->requestApi(
            'GET',

            'https://api.heigit.org/photon/v1/api',

            [
                'q' => $kataKunci,
                'countrycode' => 'ID',
                'limit' => 10,
            ]
        );

        $features = $hasil['features'] ?? [];

        $daftarLokasi = [];

        if (! is_array($features)) {
            $features = [];
        }

        foreach ($features as $feature) {

            $properties = $feature['properties'] ?? [];

            $geometry = $feature['geometry'] ?? [];

            $coordinates = $geometry['coordinates'] ?? [];

            if (
                ($geometry['type'] ?? null) !== 'Point'
                || ! is_array($coordinates)
                || count($coordinates) < 2
            ) {
                continue;
            }

            if (
                strtoupper(
                    (string) (
                        $properties['countrycode'] ?? ''
                    )
                ) !== 'ID'
            ) {
                continue;
            }

            // Hindari penggunaan titik pusat provinsi,
            // kabupaten atau kecamatan sebagai tujuan final.
            $osmKey = $properties['osm_key'] ?? '';

            $jenisLokasi = [
                'highway',
                'amenity',
                'shop',
                'tourism',
                'leisure',
                'office',
                'public_transport',
                'railway',
                'craft',
                'aeroway',
            ];

            if (! in_array(
                $osmKey,
                $jenisLokasi,
                true
            )) {
                continue;
            }

            // Memeriksa kecocokan kode pos jika tersedia
            // pada hasil pencarian.
            $kodePosHasil = (string) (
                $properties['postcode'] ?? ''
            );

            if (
                $kodePosHasil !== ''
                && preg_match_all(
                    '/\b[0-9]{5}\b/',
                    $kodePosHasil,
                    $kodePosList
                )
                && ! in_array(
                    $data['kode_pos'],
                    $kodePosList[0],
                    true
                )
            ) {
                continue;
            }

            $point = $this->koordinat(
                $coordinates[0],
                $coordinates[1]
            );

            if ($point === null) {
                continue;
            }

            $nama = $properties['name']
                ?? $properties['street']
                ?? '';

            if (
                ! is_string($nama)
                || trim($nama) === ''
            ) {
                continue;
            }

            $bagianAlamat = [
                $nama,
                $properties['street'] ?? null,
                $properties['district'] ?? null,
                $properties['city'] ?? null,
                $properties['county'] ?? null,
                $properties['state'] ?? null,
                $properties['postcode'] ?? null,
            ];

            $bagianAlamat = array_filter(
                $bagianAlamat,
                fn ($nilai) =>
                    is_string($nilai)
                    && trim($nilai) !== ''
            );

            $label = implode(
                ', ',
                array_unique($bagianAlamat)
            );

            $label = mb_substr(
                $label,
                0,
                500
            );

            $idLokasi = Str::random(32);

            $koordinatTeks = sprintf(
                '%.6F, %.6F',
                $point[1],
                $point[0]
            );

            $daftarLokasi[$idLokasi] = [
                'id' => $idLokasi,

                'label' => $label,

                'point' => $point,

                'jenis' => $osmKey === 'highway'
                    ? 'Jalan - titik perkiraan'
                    : 'Lokasi umum',

                'koordinat' => $koordinatTeks,

                'map_url' =>
                    'https://www.google.com/maps/search/?api=1&query='
                    . rawurlencode($koordinatTeks),
            ];

            if (count($daftarLokasi) >= 6) {
                break;
            }
        }

        if (empty($daftarLokasi)) {
            $this->gagal(
                'Lokasi belum ditemukan. Periksa kode pos dan nama jalan, atau gunakan nama lokasi umum yang lebih dikenal.'
            );
        }

        session()->forget(
            self::SESSION_ESTIMASI
        );

        session()->put(
            self::SESSION_LOKASI,
            [
                'identitas' => $identitas,

                'lokasi' => $daftarLokasi,

                'expires_at' => time() + 900,
            ]
        );

        return $this->daftarPublik(
            $daftarLokasi
        );
    }

    // Data yang dikirim ke tampilan pelanggan
    private function daftarPublik(
        array $daftar
    ): array {
        return array_values(
            array_map(
                fn ($lokasi) => [
                    'id' => $lokasi['id'],
                    'label' => $lokasi['label'],
                    'jenis' => $lokasi['jenis'],
                    'map_url' => $lokasi['map_url'],
                ],
                $daftar
            )
        );
    }

    // Menghitung jarak dari lokasi yang dipilih pelanggan
    public function buatEstimasi(
        string $idCustomer,
        array $data
    ): array {
        [$asal, $identitas] = $this->konteks(
            $idCustomer,
            $data
        );

        $idLokasi = $data['titik_kirim'];

        $estimasiLama = session()->get(
            self::SESSION_ESTIMASI
        );

        if (
            is_array($estimasiLama)
            && ($estimasiLama['identitas'] ?? null)
                === $identitas
            && ($estimasiLama['titik_kirim'] ?? null)
                === $idLokasi
            && ($estimasiLama['expires_at'] ?? 0)
                > time()
        ) {
            return $estimasiLama;
        }

        $pencarian = session()->get(
            self::SESSION_LOKASI
        );

        if (
            ! is_array($pencarian)
            || ($pencarian['identitas'] ?? null)
                !== $identitas
            || ($pencarian['expires_at'] ?? 0)
                <= time()
        ) {
            $this->gagal(
                'Hasil pencarian lokasi telah berubah atau kedaluwarsa. Silakan cari lokasi kembali.'
            );
        }

        $lokasi = $pencarian['lokasi'][$idLokasi]
            ?? null;

        if (! is_array($lokasi)) {
            $this->gagal(
                'Silakan pilih lokasi pengiriman yang tersedia.'
            );
        }

        $hasil = $this->requestApi(
            'POST',

            'https://api.heigit.org/openrouteservice/v2/directions/driving-car/json',

            [
                'coordinates' => [
                    $asal,
                    $lokasi['point'],
                ],

                'instructions' => false,
            ]
        );

        $jarakMeter = data_get(
            $hasil,
            'routes.0.summary.distance'
        );

        if (
            ! is_numeric($jarakMeter)
            || ! is_finite((float) $jarakMeter)
            || (float) $jarakMeter < 0
        ) {
            $this->gagal(
                'Jarak pengiriman tidak ditemukan.'
            );
        }

        $jarakMeter = (int) ceil(
            (float) $jarakMeter
        );

        $estimasi = [
            'identitas' => $identitas,

            'titik_kirim' => $idLokasi,

            'nama_lokasi' => $lokasi['label'],

            'koordinat' => $lokasi['koordinat'],

            'jarak_meter' => $jarakMeter,

            'jarak_km' => $jarakMeter / 1000,

            'ongkir' => self::tarif($jarakMeter),

            'expires_at' => time() + 900,
        ];

        session()->put(
            self::SESSION_ESTIMASI,
            $estimasi
        );

        return $estimasi;
    }

    // Memastikan ongkir valid sebelum menyimpan pesanan
    public function ambilEstimasi(
        string $idCustomer,
        array $data
    ): array {
        [, $identitas] = $this->konteks(
            $idCustomer,
            $data
        );

        $estimasi = session()->get(
            self::SESSION_ESTIMASI
        );

        if (
            ! is_array($estimasi)
            || ($estimasi['identitas'] ?? null)
                !== $identitas
            || ($estimasi['titik_kirim'] ?? null)
                !== ($data['titik_kirim'] ?? null)
            || ($estimasi['expires_at'] ?? 0)
                <= time()
        ) {
            $this->gagal(
                'Silakan cari lokasi dan hitung kembali ongkos kirim sebelum melanjutkan pesanan.'
            );
        }

        return $estimasi;
    }

    // Menggabungkan seluruh bagian alamat
    // ke kolom alamat yang sudah tersedia
    public function alamatLengkap(
        array $data,
        array $estimasi
    ): string {
        return trim($data['alamat'])

            . "\nKelurahan/Desa: "
            . trim($data['kelurahan'])

            . "\nKecamatan: "
            . trim($data['kecamatan'])

            . "\nKabupaten/Kota: "
            . trim($data['kabupaten'])

            . "\nProvinsi: "
            . trim($data['provinsi'])

            . "\nKode Pos: "
            . trim($data['kode_pos'])

            . "\nLokasi pengiriman: "
            . $estimasi['nama_lokasi']

            . "\nKoordinat pengiriman: "
            . $estimasi['koordinat'];
    }
}