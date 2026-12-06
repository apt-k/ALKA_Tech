<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $table = 'admin';
    protected $primaryKey = 'id_admin';
    protected $fillable = [
        'username',
        'password',
        'nama_admin',
        'no_hp',
    ];
    protected $hidden = [
        'password',
    ];
    protected function casts(): array
    {
        return [ 'password' => 'hashed', ];
    }

    public function tentangUsaha(): HasMany
    {
        return $this->hasMany(TentangUsaha::class, 'id_admin', 'id_admin');
    }
    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'id_admin', 'id_admin');
    }
    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_admin', 'id_admin');
    }
}    
