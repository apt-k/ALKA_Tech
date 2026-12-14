<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    protected $table = 'kategori';
    protected $primaryKey = 'id_kategori';
    protected $fillable = [
        'nama_kategori',
    ];

    public static function ambilKategori()
    {
        return self::orderBy(
            'nama_kategori')->get();
    }

    public function produk(): HasMany { 
        return $this->hasMany(Produk::class, 
        'id_kategori', 'id_kategori'); }
}
