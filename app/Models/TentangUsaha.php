<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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

    protected $casts = [
        'informasi_tambahan' => 'array',
    ];

    public function informasiTambahan(): array
    {
        if ($this->informasi_tambahan !== null) {
            return $this->informasi_tambahan;
        }

        // Profil lama masih dapat dibaca sampai disimpan kembali oleh admin.
        try {
            $disk = Storage::disk('local');
            $path = 'tentang-usaha/informasi.json';

            if ($disk->exists($path)) {
                $data = json_decode($disk->get($path), true, 512, JSON_THROW_ON_ERROR);

                return is_array($data) ? $data : [];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return [];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
}
