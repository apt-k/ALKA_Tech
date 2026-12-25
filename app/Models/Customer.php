<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    protected $table = 'customer';

    protected $primaryKey = 'id_customer';

    protected $fillable = [
        'nama_customer',
        'email',
        'google_id',
        'no_hp',
        'alamat',
        'status_akun',
    ];

    protected $attributes = [
        'status_akun' => 'Aktif',
    ];

    public function keranjang(): HasMany
    {
        return $this->hasMany(
            Keranjang::class,
            'id_customer',
            'id_customer'
        );
    }

    public function kustomisasi(): HasMany
    {
        return $this->hasMany(
            Kustomisasi::class,
            'id_customer',
            'id_customer'
        );
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(
            Pesanan::class,
            'id_customer',
            'id_customer'
        );
    }

    /**
     * Mengambil seluruh daftar pelanggan (dengan opsi filter status akun).
     */
    public static function ambilPelanggan(
        ?string $status_akun = null,
        int $perPage = 10
    ): LengthAwarePaginator
    {
        return self::query()
            ->when(
                in_array($status_akun, ['Aktif', 'Nonaktif'], true),
                function (Builder $q) use ($status_akun) {
                    $q->where('status_akun', $status_akun);
                }
            )
            ->withCount('pesanan')
            ->orderByDesc('created_at')
            ->orderByDesc('id_customer')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mencari daftar pelanggan berdasarkan nama_customer
     * atau email (dengan opsi filter status).
     */
    public static function cariPelanggan(
        string $kata_kunci,
        ?string $status_akun = null,
        int $perPage = 10
    ): LengthAwarePaginator
    {
        return self::query()
            ->when(
                $kata_kunci !== '',
                function (Builder $q) use ($kata_kunci) {

                    $q->where(function (Builder $sub) use ($kata_kunci) {

                        $sub->where(
                            'nama_customer',
                            'like',
                            "%{$kata_kunci}%"
                        )
                        ->orWhere(
                            'email',
                            'like',
                            "%{$kata_kunci}%"
                        )
                        ->orWhere(
                            'no_hp',
                            'like',
                            "%{$kata_kunci}%"
                        );

                    });

                }
            )
            ->when(
                in_array($status_akun, ['Aktif', 'Nonaktif'], true),
                function (Builder $q) use ($status_akun) {
                    $q->where('status_akun', $status_akun);
                }
            )
            ->withCount('pesanan')
            ->orderByDesc('created_at')
            ->orderByDesc('id_customer')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil satu data detail pelanggan berdasarkan id_customer.
     */
    public static function ambilDetailPelanggan(
        int $id_customer
    ): ?self
    {
        return self::query()
            ->withCount('pesanan')
            ->find($id_customer);
    }

    /**
     * Mengubah status_akun pelanggan (Aktif / Nonaktif).
     */
    public function ubahStatusAkun(
        string $status_baru
    ): bool
    {
        if (
            ! in_array(
                $status_baru,
                ['Aktif', 'Nonaktif'],
                true
            )
        ) {
            return false;
        }

        return $this->update([
            'status_akun' => $status_baru
        ]);
    }

    /**
     * Menghapus data pelanggan jika belum memiliki pesanan terkait.
     */
    public function hapusPelanggan(): bool
    {
        if ($this->pesanan()->exists()) {
            return false;
        }

        return (bool) $this->delete();
    }

    /**
     * Format kode pelanggan seperti pada desain Figma (CUST-001).
     */
    public function kodePelanggan(): string
    {
        return 'CUST-' . str_pad(
            (string) $this->id_customer,
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    /**
     * Ambil maksimal 2 huruf inisial nama pelanggan untuk avatar bulat.
     */
    public function inisialNama(): string
    {
        $kata = preg_split(
            '/\s+/',
            trim($this->nama_customer ?: 'P')
        );

        $inisial = '';

        foreach (array_slice($kata, 0, 2) as $k) {
            $inisial .= mb_strtoupper(
                mb_substr($k, 0, 1)
            );
        }

        return $inisial !== '' ? $inisial : 'P';
    }


    // ==========================================
    // PENGELOLAAN ALAMAT PROFIL PELANGGAN
    // ==========================================

    private const LABEL_ALAMAT = [
        'provinsi' => 'Provinsi: ',
        'kabupaten' => 'Kabupaten/Kota: ',
        'kecamatan' => 'Kecamatan: ',
        'kelurahan' => 'Kelurahan/Desa: ',
        'kode_pos' => 'Kode Pos: ',
        'lokasi_umum' => 'Nama Jalan: ',
    ];

    /**
     * Memisahkan alamat tersimpan menjadi bagian-bagian alamat.
     */
    public static function pecahAlamat(
        ?string $alamat
    ): array
    {
        $alamatAsli = trim(
            (string) $alamat
        );

        $hasil = [
            'provinsi' => '',
            'kabupaten' => '',
            'kecamatan' => '',
            'kelurahan' => '',
            'kode_pos' => '',
            'lokasi_umum' => '',
            'alamat' => $alamatAsli,
        ];

        // Jika pelanggan belum memiliki alamat
        if ($alamatAsli === '') {
            return $hasil;
        }

        $baris = preg_split(
            '/\R/u',
            $alamatAsli
        );

        if (! is_array($baris)) {
            return $hasil;
        }

        $jumlahField = count(
            self::LABEL_ALAMAT
        );

        // Mempertahankan alamat lama yang belum terstruktur
        if (count($baris) <= $jumlahField) {
            return $hasil;
        }

        $metadata = array_slice(
            $baris,
            -$jumlahField
        );

        $alamatTerstruktur = $hasil;

        foreach (self::LABEL_ALAMAT as $field => $label) {

            $nilai = array_shift(
                $metadata
            );

            if (
                ! is_string($nilai)
                || ! str_starts_with($nilai, $label)
            ) {
                return $hasil;
            }

            $nilai = trim(
                substr(
                    $nilai,
                    strlen($label)
                )
            );

            if ($nilai === '') {
                return $hasil;
            }

            $alamatTerstruktur[$field] = $nilai;
        }

        // Mengambil bagian alamat lengkap
        $alamatTerstruktur['alamat'] = trim(
            implode(
                "\n",
                array_slice(
                    $baris,
                    0,
                    -$jumlahField
                )
            )
        );

        return $alamatTerstruktur;
    }

    /**
     * Menggabungkan seluruh informasi alamat ke kolom alamat.
     */
    public static function gabungkanAlamat(
        array $data
    ): string
    {
        $alamatLengkap = trim(
            (string) ($data['alamat'] ?? '')
        );

        foreach (self::LABEL_ALAMAT as $field => $label) {

            $nilai = trim(
                (string) ($data[$field] ?? '')
            );

            // Menjaga informasi wilayah tetap dalam satu baris
            $nilai = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $nilai
                ) ?? ''
            );

            $alamatLengkap .=
                "\n" . $label . $nilai;
        }

        return $alamatLengkap;
    }
}