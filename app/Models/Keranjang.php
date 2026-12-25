<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keranjang extends Model
{
    protected $table = 'keranjang';
    protected $primaryKey = 'id_keranjang';
    protected $fillable = [
        'id_customer',
        'id_produk',
        'jumlah',
    ]; 

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 
        'id_customer');
    }
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 
        'id_produk');
    }
}
