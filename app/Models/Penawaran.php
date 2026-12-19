<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penawaran extends Model
{
    protected $table = 'penawaran';
    protected $primaryKey = 'id_penawaran';
    protected $fillable = [
        'id_pesanan',
        'harga_final',
        'harga_tawar',
        'estimasi_pengerjaan',
        'catatan',
        'status_penawaran',
        'tanggal_penawaran',
    ];

    protected function casts(): array
    {
        return [
            'harga_final' => 'decimal:2',
            'harga_tawar' => 'decimal:2',
            'tanggal_penawaran' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Harga yang disepakati: harga tawar pelanggan bila disetujui admin, selain itu harga final admin
    public function hargaSepakat(): float
    {
        return $this->status_penawaran === 'Disetujui' && $this->harga_tawar !== null
            ? (float) $this->harga_tawar
            : (float) $this->harga_final;
    }
}
