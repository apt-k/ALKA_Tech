<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    protected $fillable = [
        'id_pesanan', 'order_id_midtrans', 'metode_pembayaran',
        'jumlah_bayar', 'status_pembayaran', 'tanggal_transaksi',
    ];

    public const KELOMPOK_STATUS = [
        'berhasil' => ['settlement', 'capture'],
        'menunggu' => ['pending'],
        'gagal' => ['deny', 'failure'],
        'kedaluwarsa' => ['expire'],
        'dibatalkan' => ['cancel'],
    ];

    protected function casts(): array
    {
        return ['jumlah_bayar' => 'decimal:2', 'tanggal_transaksi' => 'datetime'];
    }

    public function pesanan(): BelongsTo { return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan'); }

    public function kodeTransaksi(): string
    {
        return 'TRX-' . str_pad($this->id_transaksi, 6, '0', STR_PAD_LEFT);
    }

    // [teks, kelas CSS]
    public static function labelStatusDari(?string $status): array
    {
        return match (true) {
            in_array($status, ['settlement', 'capture'], true) => ['Berhasil', 'tx-ok'],
            $status === 'pending' => ['Menunggu', 'tx-warn'],
            in_array($status, ['deny', 'failure'], true) => ['Gagal', 'tx-bad'],
            $status === 'expire' => ['Kedaluwarsa', 'tx-gray'],
            $status === 'cancel' => ['Dibatalkan', 'tx-gray'],
            default => [ucfirst((string) $status), 'tx-gray'],
        };
    }

    // [label singkat, keterangan]
    public static function labelMetode(?string $tipe): array
    {
        return match ($tipe) {
            null, '' => ['-', 'Belum dipilih'],
            'bank_transfer' => ['VA', 'Virtual Account'],
            'echannel' => ['Mandiri', 'Bill Payment'],
            'gopay' => ['GoPay', 'E-Wallet'],
            'shopeepay' => ['ShopeePay', 'E-Wallet'],
            'qris' => ['QRIS', 'QR Pay'],
            'credit_card' => ['Kartu', 'Kartu Kredit/Debit'],
            'cstore' => ['Gerai', 'Minimarket'],
            default => [strtoupper(str_replace('_', ' ', $tipe)), ''],
        };
    }
}