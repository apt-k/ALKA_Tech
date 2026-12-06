<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kustomisasi extends Model
{
    protected $table = 'kustomisasi';
    protected $primaryKey = 'id_kustomisasi';
    protected $fillable = [
        'id_customer',
        'id_produk',
        'ukuran',
        'model',
        'warna',
        'keterangan',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function produk(): HasOne
    {
        return $this->hasOne(Produk::class, 'id_produk', 'id_produk');
    }
    public function pesanan(): HasOne
    {
        return $this->hasOne(Pesanan::class, 'id_kustomisasi', 'id_kustomisasi');
    }
}
