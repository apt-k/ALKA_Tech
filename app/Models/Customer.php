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
        return $this->hasMany(Keranjang::class, 'id_customer', 'id_customer');
    }

    public function kustomisasi(): HasMany
    {
        return $this->hasMany(Kustomisasi::class, 'id_customer', 'id_customer');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_customer', 'id_customer');
    }

    /**
     * Mengambil seluruh daftar pelanggan (dengan opsi filter status akun).
     */
    public static function ambilPelanggan(?string $status_akun = null, int $perPage = 10): LengthAwarePaginator
    {
        return self::query()
            ->when(in_array($status_akun, ['Aktif', 'Nonaktif'], true), function (Builder $q) use ($status_akun) {
                $q->where('status_akun', $status_akun);
            })
            ->withCount('pesanan')
            ->orderByDesc('created_at')
            ->orderByDesc('id_customer')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mencari daftar pelanggan berdasarkan nama_customer atau email (dengan opsi filter status).
     */
    public static function cariPelanggan(string $kata_kunci, ?string $status_akun = null, int $perPage = 10): LengthAwarePaginator
    {
        return self::query()
            ->when($kata_kunci !== '', function (Builder $q) use ($kata_kunci) {
                $q->where(function (Builder $sub) use ($kata_kunci) {
                    $sub->where('nama_customer', 'like', "%{$kata_kunci}%")
                        ->orWhere('email', 'like', "%{$kata_kunci}%")
                        ->orWhere('no_hp', 'like', "%{$kata_kunci}%");
                });
            })
            ->when(in_array($status_akun, ['Aktif', 'Nonaktif'], true), function (Builder $q) use ($status_akun) {
                $q->where('status_akun', $status_akun);
            })
            ->withCount('pesanan')
            ->orderByDesc('created_at')
            ->orderByDesc('id_customer')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil satu data detail pelanggan berdasarkan id_customer.
     */
    public static function ambilDetailPelanggan(int $id_customer): ?self
    {
        return self::query()
            ->withCount('pesanan')
            ->find($id_customer);
    }

    /**
     * Mengubah status_akun pelanggan (Aktif / Nonaktif).
     */
    public function ubahStatusAkun(string $status_baru): bool
    {
        if (! in_array($status_baru, ['Aktif', 'Nonaktif'], true)) {
            return false;
        }

        return $this->update(['status_akun' => $status_baru]);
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
        return 'CUST-' . str_pad((string) $this->id_customer, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil maksimal 2 huruf inisial nama pelanggan untuk avatar bulat.
     */
    public function inisialNama(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_customer ?: 'P'));
        $inisial = '';

        foreach (array_slice($kata, 0, 2) as $k) {
            $inisial .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $inisial !== '' ? $inisial : 'P';
    }
}