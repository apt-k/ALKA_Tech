<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    protected $fillable = [
        'id_customer',
        'id_kustomisasi',
        'id_admin',
        'tanggal_pesanan',
        'jenis_pesanan',
        'status_pesanan',
        'total_harga',
        'nama_penerima',
        'no_hp',
        'alamat',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesanan' => 'datetime',
            'total_harga' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function kustomisasi(): BelongsTo
    {
        return $this->belongsTo(Kustomisasi::class, 'id_kustomisasi', 'id_kustomisasi');
    }
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }
    public function penawaran(): HasMany
    {
        return $this->hasMany(Penawaran::class, 'id_pesanan', 'id_pesanan');
    }
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pesanan', 'id_pesanan');
    }
}
