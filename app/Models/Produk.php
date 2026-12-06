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
        'id_kategori',
        'id_admin',
        'nama_produk',
        'harga',
        'deskripsi',
        'ukuran',
        'bahan',
        'model',
        'warna',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
        ];
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        return Str::startsWith($this->foto, ['http://', 'https://']) ? $this->foto : asset($this->foto);
    }
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
    public function keranjang(): HasMany
    {
        return $this->hasMany(Keranjang::class, 'id_produk', 'id_produk');
    }
    public function kustomisasi(): HasMany
    {
        return $this->hasMany(Kustomisasi::class, 'id_produk', 'id_produk');
    }
    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_produk', 'id_produk');
    }
}
