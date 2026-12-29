<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Produk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'id_produk';
    protected $fillable = [
        'id_kategori','id_admin','nama_produk','harga','deskripsi',
        'ukuran','bahan','model','warna','foto',
    ];

     public static function ambilProduk()
    {
        return self::with('kategori')->orderByDesc('id_produk')->paginate(12);
    }

    public static function cariProduk($nama_produk)
    {
        $kataKunci = preg_split('/\s+/', trim($nama_produk), -1, PREG_SPLIT_NO_EMPTY);

        return self::with('kategori')
            ->where(function ($query) use ($kataKunci) {
                foreach ($kataKunci as $kata) {
                    $pola = '%' . Str::lower($kata) . '%';

                    $query->where(function ($subQuery) use ($pola) {
                        $subQuery->whereRaw('LOWER(nama_produk) LIKE ?', [$pola])
                            ->orWhereRaw('LOWER(deskripsi) LIKE ?', [$pola])
                            ->orWhereRaw('LOWER(bahan) LIKE ?', [$pola])
                            ->orWhereRaw('LOWER(model) LIKE ?', [$pola])
                            ->orWhereRaw('LOWER(warna) LIKE ?', [$pola])
                            ->orWhereHas('kategori', function ($kategoriQuery) use ($pola) {
                                $kategoriQuery->whereRaw('LOWER(nama_kategori) LIKE ?', [$pola]);
                            });
                    });
                }
            })
            ->orderByDesc('id_produk')
            ->paginate(12)
            ->withQueryString();
    }

    public static function ambilProdukByKategori($id_kategori)
    {
        return self::with('kategori')
            ->where('id_kategori', $id_kategori)
            ->orderByDesc('id_produk')
            ->paginate(12);
    }

    public static function ambilDetailProduk($id_produk)
    {
        return self::with('kategori')->find($id_produk);
    }

    public function kategori(): BelongsTo { return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori'); }
    public function admin(): BelongsTo { return $this->belongsTo(Admin::class, 'id_admin', 'id_admin'); }
    public function keranjang(): HasMany { return $this->hasMany(Keranjang::class, 'id_produk', 'id_produk'); }
    public function kustomisasi(): HasMany { return $this->hasMany(Kustomisasi::class, 'id_produk', 'id_produk'); }
    public function detailPesanan(): HasMany { return $this->hasMany(DetailPesanan::class, 'id_produk', 'id_produk'); }

    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        return Str::startsWith($this->foto, ['http://', 'https://']) ? $this->foto : asset($this->foto);
    }
}
