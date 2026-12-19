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
        'ongkir',
        'nama_penerima',
        'no_hp',
        'alamat',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesanan' => 'datetime',
            'total_harga' => 'decimal:2',
            'ongkir' => 'decimal:2',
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

    private const PELACAK_STANDAR = [
    'Menunggu Pembayaran' => ['done', 'active', 'todo', 'todo', 'todo'],
    'Sudah Dibayar'       => ['done', 'active', 'todo', 'todo', 'todo'],
    'Diproses'            => ['done', 'active', 'todo', 'todo', 'todo'],
    'Dikerjakan'          => ['done', 'done', 'active', 'todo', 'todo'],
    'Dikirim'             => ['done', 'done', 'done', 'active', 'todo'],
    'Selesai'             => ['done', 'done', 'done', 'done', 'done'],
    ];

    private const PELACAK_KUSTOM = [
        'Menunggu Penawaran'  => ['active', 'next', 'todo', 'todo', 'todo'],
        'Penawaran Dikirim'   => ['done', 'active', 'todo', 'todo', 'todo'],
        'Negosiasi'           => ['done', 'active', 'todo', 'todo', 'todo'],
        'Menunggu Pembayaran' => ['done', 'done', 'next', 'todo', 'todo'],
        'Sudah Dibayar'       => ['done', 'done', 'active', 'todo', 'todo'],
        'Diproses'            => ['done', 'done', 'active', 'todo', 'todo'],
        'Dikerjakan'          => ['done', 'done', 'active', 'todo', 'todo'],
        'Dikirim'             => ['done', 'done', 'done', 'active', 'todo'],
        'Selesai'             => ['done', 'done', 'done', 'done', 'done'],
    ];

    public static function ambilRiwayatPesanan($id_customer)
    {
        return self::with(['detailPesanan.produk', 'kustomisasi.produk', 'penawaran'])
            ->where('id_customer', $id_customer)
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id_pesanan')
            ->get();
    }

    public static function ambilDetailPesanan($id_pesanan, $id_customer)
    {
        return self::with(['kustomisasi.produk', 'detailPesanan.produk', 'penawaran', 'admin', 'transaksi'])
            ->where('id_pesanan', $id_pesanan)
            ->where('id_customer', $id_customer)
            ->first();
    }

    public function transaksiTerbaru()
    {
        return $this->transaksi->sortByDesc('id_transaksi')->first();
    }

    public function penawaranTerbaru()
    {
        return $this->penawaran->sortByDesc('id_penawaran')->first();
    }

    public function badgeStatus(): array
    {
        return match ($this->status_pesanan) {
            'Menunggu Penawaran'  => ['Diajukan (Menunggu Penawaran)', 'st-info', 'bi-hourglass-split'],
            'Penawaran Dikirim'   => ['Penawaran Dikirim', 'st-info', 'bi-file-earmark-text'],
            'Negosiasi'           => ['Diajukan (Tahap Negosiasi)', 'st-info', 'bi-hourglass-split'],
            'Menunggu Pembayaran' => ['Menunggu Pembayaran', 'st-warn', 'bi-clock'],
            'Sudah Dibayar'       => ['Sudah Dibayar', 'st-ok', 'bi-check-circle'],
            'Diproses', 'Dikerjakan', 'Dikirim' => [$this->status_pesanan, 'st-blue', 'bi-gear'],
            'Selesai'             => ['Selesai', 'st-ok', 'bi-check-circle'],
            default               => ['Dibatalkan', 'st-bad', 'bi-x-circle'],
        };
    }

    public function tahapPelacakan(): array
    {
        if ($this->status_pesanan === 'Dibatalkan') {
            return [];
        }

        $kustom = $this->jenis_pesanan === 'Kustom';
        $waktu = $this->tanggal_pesanan?->copy()->locale('id')->translatedFormat('d M H:i');

        $tahap = $kustom
            ? [['Diajukan', $waktu], ['Negosiasi', 'Estimasi Biaya'], ['Dikerjakan', 'Fabrikasi Bengkel'], ['Dikirim', 'Armada ALKA'], ['Selesai', 'Serah Terima']]
            : [['Diterima', $waktu], ['Diproses', match ($this->status_pesanan) {
                'Menunggu Pembayaran' => 'Menunggu Verifikasi',
                'Sudah Dibayar'       => 'Pembayaran Diterima',
                'Diproses'            => 'Sedang Diproses',
                default               => 'Terverifikasi',
            }], ['Dikerjakan', 'Fabrikasi'], ['Dikirim', 'Logistik Internal'], ['Selesai', 'Pemasangan']];

        $keadaan = ($kustom ? self::PELACAK_KUSTOM : self::PELACAK_STANDAR)[$this->status_pesanan]
            ?? ['todo', 'todo', 'todo', 'todo', 'todo'];

        return collect($tahap)->map(fn ($t, $i) => [
            'no' => $i + 1,
            'judul' => $t[0],
            'sub' => $t[1],
            'state' => $keadaan[$i],
        ])->all();

    }

    // ===== Pengelolaan Pesanan (Admin) =====

    public const TAHAP_PRODUKSI = ['Sudah Dibayar', 'Diproses', 'Dikerjakan', 'Dikirim', 'Selesai'];

    public function nomorPesanan(): string
    {
        return 'PSN-' . $this->tanggal_pesanan->format('Y') . '-' . str_pad($this->id_pesanan, 3, '0', STR_PAD_LEFT);
    }

    public function infoPembayaran(): array
    {
        $tagihan = (float) $this->total_harga + (float) $this->ongkir;
        $dibayar = (float) $this->transaksi
            ->whereIn('status_pembayaran', ['settlement', 'capture'])
            ->sum('jumlah_bayar');

        return [
            'tagihan' => $tagihan,
            'dibayar' => $dibayar,
            'lunas' => $tagihan > 0 && $dibayar >= $tagihan,
        ];
    }

    public function kelasBadgeAdmin(): array
    {
        return match ($this->status_pesanan) {
            'Menunggu Penawaran', 'Menunggu Pembayaran' => ['b-warn', 'bi-hourglass-split'],
            'Penawaran Dikirim', 'Negosiasi' => ['b-info', 'bi-tag'],
            'Sudah Dibayar', 'Selesai' => ['b-ok', 'bi-check-circle'],
            'Diproses', 'Dikerjakan', 'Dikirim' => ['b-info', 'bi-gear'],
            default => ['b-bad', 'bi-x-circle'],
        };
    }

    public function opsiStatusAdmin(): array
    {
        $sekarang = $this->status_pesanan;

        if (in_array($sekarang, ['Selesai', 'Dibatalkan'], true)) {
            return [];
        }

        $lunas = $this->infoPembayaran()['lunas'];
        $posisi = array_search($sekarang, self::TAHAP_PRODUKSI, true); // false bila belum dibayar
        $tahapPenawaran = in_array($sekarang, ['Menunggu Penawaran', 'Penawaran Dikirim', 'Negosiasi'], true);

        $uraian = [
            'Diproses' => 'Pesanan telah diverifikasi, spesifikasi teknis dikunci, dan stok bahan sedang disiapkan.',
            'Dikerjakan' => 'Proses pemotongan profil, perakitan, pemotongan kaca, dan pemasangan komponen di workshop.',
            'Dikirim' => 'Produk selesai difabrikasi dan sedang dikirim ke lokasi pelanggan.',
            'Selesai' => 'Produk telah diterima atau terpasang, lolos pemeriksaan akhir, dan serah terima selesai.',
        ];

        $opsi = [[
            'status' => $sekarang,
            'uraian' => 'Status pesanan saat ini.',
            'aktif' => true,
            'terkunci' => false,
            'final' => false,
            'bahaya' => false,
        ]];

        // Pada tahap penawaran, status mengikuti penawaran (hanya boleh dibatalkan)
        if (! $tahapPenawaran) {
            foreach (['Diproses', 'Dikerjakan', 'Dikirim', 'Selesai'] as $tahap) {
                $urutan = array_search($tahap, self::TAHAP_PRODUKSI, true);

                if ($posisi !== false && $urutan <= $posisi) {
                    continue;
                }

                $opsi[] = [
                    'status' => $tahap,
                    'uraian' => $uraian[$tahap],
                    'aktif' => false,
                    'terkunci' => ! $lunas,
                    'final' => $tahap === 'Selesai',
                    'bahaya' => false,
                ];
            }
        }

        $opsi[] = [
            'status' => 'Dibatalkan',
            'uraian' => 'Pesanan dibatalkan. Tindakan ini tidak dapat diurungkan.',
            'aktif' => false,
            'terkunci' => false,
            'final' => false,
            'bahaya' => true,
        ];

        return $opsi;
    }
}