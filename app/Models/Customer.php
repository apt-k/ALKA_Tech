<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Eloquent\Relations\HasMany;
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
    ];
    
    public function keranjang()
    {
        return $this->hasMany(Keranjang::class, 'id_customer', 'id_customer');
    }
    public function kustomisasi()
    {
        return $this->hasMany(Kustomisasi::class, 'id_customer', 'id_customer');
    }
    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'id_customer', 'id_customer');
    }
}
