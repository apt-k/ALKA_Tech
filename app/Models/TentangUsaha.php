<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TentangUsaha extends Model
{
    protected $table = 'tentang_usaha';
    protected $primaryKey = 'id_usaha';
    protected $fillable = [
        'id_admin',
        'nama_usaha',
        'sejarah',
        'visi',
        'no_telepon',
        'email',
        'alamat',
        'link_maps',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
}
