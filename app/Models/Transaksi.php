<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection as SupportCollection;

class Transaksi extends Model
{
    public const STATUS_LUNAS = ['settlement', 'capture', 'berhasil'];

    /**
     * Kelompok status yang digunakan oleh filter pengelolaan transaksi.
     * Kunci array ini harus sama dengan nilai pada select di view admin.
     */
    public const KELOMPOK_STATUS = [
        'berhasil' => self::STATUS_LUNAS,
        'menunggu' => ['pending'],
        'gagal' => ['deny', 'failure'],
        'kedaluwarsa' => ['expire'],
        'dibatalkan' => ['cancel'],
    ];

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'id_pesanan',
        'order_id_midtrans',
        'metode_pembayaran',
        'jumlah_bayar',
        'status_pembayaran',
        'tanggal_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'decimal:2',
            'tanggal_transaksi' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    /**
     * Mengubah status Midtrans menjadi label dan kelas CSS yang dipakai admin.
     */
    public static function labelStatusDari(?string $status): array
    {
        return match (strtolower((string) $status)) {
            'settlement', 'capture', 'berhasil' => ['Berhasil', 'tx-ok'],
            'pending' => ['Menunggu', 'tx-warn'],
            'expire' => ['Kedaluwarsa', 'tx-bad'],
            'cancel' => ['Dibatalkan', 'tx-gray'],
            'deny', 'failure' => ['Gagal', 'tx-bad'],
            default => [ucfirst((string) $status ?: 'Tidak diketahui'), 'tx-gray'],
        };
    }

    /**
     * Mengubah payment type Midtrans menjadi badge singkat dan nama metode.
     */
    public static function labelMetode(?string $metode): array
    {
        $kunci = strtolower(trim((string) $metode));

        return match (true) {
            str_contains($kunci, 'credit_card') || str_contains($kunci, 'card')
                => ['CARD', 'Kartu Kredit'],
            $kunci === 'qris' => ['QRIS', 'QRIS'],
            $kunci === 'gopay' => ['GOPAY', 'GoPay'],
            $kunci === 'shopeepay' => ['SPAY', 'ShopeePay'],
            str_contains($kunci, 'bank_transfer') || str_ends_with($kunci, '_va')
                => ['VA', 'Virtual Account'],
            $kunci === 'cstore' => ['CS', 'Convenience Store'],
            $kunci === 'akulaku' => ['AKU', 'Akulaku'],
            $kunci === '' => ['-', 'Belum dipilih'],
            default => [strtoupper($kunci), ucwords(str_replace('_', ' ', $kunci))],
        };
    }

    /**
     * Kode transaksi yang aman ditampilkan ketika order ID Midtrans tersedia.
     */
    public function kodeTransaksi(): string
    {
        return $this->order_id_midtrans ?: 'TRX-' . str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Mengambil seluruh transaksi lunas dalam rentang tanggal tertentu.
     */
    public static function ambilLaporanPeriode(string $tanggal_mulai, string $tanggal_akhir): Collection
    {
        return self::query()
            ->with(['pesanan.customer'])
            ->whereIn('status_pembayaran', self::STATUS_LUNAS)
            ->whereDate('tanggal_transaksi', '>=', $tanggal_mulai)
            ->whereDate('tanggal_transaksi', '<=', $tanggal_akhir)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi')
            ->get();
    }

    /**
     * Mengelompokkan transaksi lunas per tanggal untuk tabel rekap & grafik batang.
     */
    public static function ambilRekapHarian(Collection $transaksi): SupportCollection
    {
        return $transaksi
            ->groupBy(fn (self $trx) => $trx->tanggal_transaksi->format('Y-m-d'))
            ->map(function (Collection $grup, string $tanggal) {
                $nomorPesanan = $grup
                    ->map(fn (self $trx) => $trx->pesanan ? $trx->pesanan->nomorPesanan() : $trx->order_id_midtrans)
                    ->unique()
                    ->values();

                $keterangan = $nomorPesanan->count() <= 2
                    ? $nomorPesanan->implode(', ')
                    : $nomorPesanan->first() . ' (+' . ($nomorPesanan->count() - 1) . ' lainnya)';

                return (object) [
                    'tanggal' => $tanggal,
                    'tanggal_carbon' => $grup->first()->tanggal_transaksi->copy()->startOfDay(),
                    'jumlah_lunas' => $grup->count(),
                    'pendapatan' => (float) $grup->sum('jumlah_bayar'),
                    'keterangan' => $keterangan,
                ];
            })
            ->sortKeysDesc()
            ->values();
    }

    /**
     * Menghitung total pendapatan, jumlah transaksi lunas, dan distribusi jenis pesanan.
     */
    public static function hitungRingkasanLaporan(Collection $transaksi): array
    {
        $totalLunas = $transaksi->count();
        $totalPendapatan = (float) $transaksi->sum('jumlah_bayar');

        $jumlahStandar = $transaksi->filter(
            fn (self $trx) => strtolower((string) ($trx->pesanan->jenis_pesanan ?? 'standar')) === 'standar'
        )->count();

        $jumlahKustom = max(0, $totalLunas - $jumlahStandar);
        $persenStandar = $totalLunas > 0 ? round(($jumlahStandar / $totalLunas) * 100, 1) : 0;

        return [
            'total_pendapatan' => $totalPendapatan,
            'total_lunas' => $totalLunas,
            'jumlah_standar' => $jumlahStandar,
            'jumlah_kustom' => $jumlahKustom,
            'persen_standar' => $persenStandar,
        ];
    }
}
