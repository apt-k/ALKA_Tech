<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaksi;
use App\Service\PembayaranService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(Request $r, PembayaranService $layanan)
    {
        // Status pembayaran diperbarui otomatis dari Midtrans
        $layanan->sinkronTransaksiMenunggu(10);

        $transaksi = $this->kueri($r)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi')
            ->paginate(10)
            ->withQueryString();

        // Menghitung ringkasan transaksi tanpa menghitung
        // percobaan pembayaran berulang pada pesanan yang sama.
        $rekap = $this->ringkasanTransaksi()
            ->select(
                'status_pembayaran',
                DB::raw('COUNT(*) as n'),
                DB::raw('COALESCE(SUM(jumlah_bayar), 0) as total')
            )
            ->groupBy('status_pembayaran')
            ->get()
            ->keyBy('status_pembayaran');

        $kelompok = fn (array $kunci) => [
            (int) collect($kunci)->sum(
                fn ($k) => $rekap->get($k)->n ?? 0
            ),
            (float) collect($kunci)->sum(
                fn ($k) => $rekap->get($k)->total ?? 0
            ),
        ];

        $semua = [
            (int) $rekap->sum('n'),
            (float) $rekap->sum('total'),
        ];

        $berhasil = $kelompok(Transaksi::STATUS_LUNAS);

        $stat = [
            'semua' => $semua,

            'berhasil' => $berhasil,

            'menunggu' => $kelompok(['pending']),

            'gagal' => $kelompok([
                'expire',
                'cancel',
                'deny',
                'failure',
            ]),

            'tingkat' => $semua[0] > 0
                ? round($berhasil[0] / $semua[0] * 100, 1)
                : 0,
        ];

        return view(
            'admin.transaksi.index',
            compact('transaksi', 'stat')
        );
    }

    // Memilih transaksi utama pada setiap pesanan.
    private function ringkasanTransaksi()
    {
        $statusLunas = Transaksi::STATUS_LUNAS;

        $placeholder = implode(
            ', ',
            array_fill(0, count($statusLunas), '?')
        );

        $transaksiUtama = Transaksi::query()
            ->selectRaw(
                "COALESCE(
                    MAX(
                        CASE
                            WHEN status_pembayaran IN ($placeholder)
                            THEN id_transaksi
                            ELSE NULL
                        END
                    ),
                    MAX(id_transaksi)
                )",
                $statusLunas
            )
            ->groupBy('id_pesanan');

        return Transaksi::query()
            ->where(function ($q) use (
                $transaksiUtama,
                $statusLunas
            ) {
                $q->whereIn(
                    'id_transaksi',
                    $transaksiUtama
                )
                ->orWhereIn(
                    'status_pembayaran',
                    $statusLunas
                );
            });
    }

    public function detail(
        $id_transaksi,
        PembayaranService $layanan
    ) {
        $trx = Transaksi::with([
            'pesanan.customer',
            'pesanan.detailPesanan.produk',
            'pesanan.kustomisasi.produk',
        ])->find($id_transaksi);

        if (! $trx) {
            return response()->json([
                'pesan' => 'data tidak ditemukan'
            ], 404);
        }

        // Ambil data terbaru dari Midtrans;
        // bila gagal dipakai data lokal.
        $live = $layanan->ambilStatus(
            $trx->order_id_midtrans
        );

        if ($live) {
            $layanan->terapkan($trx, $live);
            $trx->refresh();
        }

        $lokal = fn ($v) => $v
            ? $v->copy()
                ->timezone(self::TZ)
                ->locale('id')
                ->translatedFormat('d M Y, H:i:s') . ' WIB'
            : null;

        $midtrans = fn ($v) => $v
            ? Carbon::parse($v, self::TZ)
                ->locale('id')
                ->translatedFormat('d M Y, H:i:s') . ' WIB'
            : null;

        $singkat = fn ($v) => $v
            ? $v->copy()
                ->timezone(self::TZ)
                ->locale('id')
                ->translatedFormat('d M, H:i:s') . ' WIB'
            : null;

        $pesanan = $trx->pesanan;
        $cust = $pesanan?->customer;

        $produk = $pesanan?->detailPesanan
            ->first()?->produk?->nama_produk
            ?? $pesanan?->kustomisasi?->produk?->nama_produk;

        $jumlahItem = (int) $pesanan?->detailPesanan
            ->count();

        [$teksStatus, $kelasStatus] =
            Transaksi::labelStatusDari(
                $trx->status_pembayaran
            );

        $tipe = $live->payment_type
            ?? $trx->metode_pembayaran;

        [$badge, $keterangan] =
            Transaksi::labelMetode($tipe);

        $va = isset($live->va_numbers[0])
            ? $live->va_numbers[0]
            : null;

        $bank = isset($va->bank)
            ? strtoupper($va->bank)
            : (
                isset($live->permata_va_number)
                    ? 'PERMATA'
                    : null
            );

        $nomorVa = $va->va_number
            ?? (
                $live->permata_va_number
                ?? ($live->bill_key ?? null)
            );

        // Jejak status yang benar-benar tercatat
        $log = [[
            'judul' => 'Transaction Created (Pending)',

            'waktu' => $singkat(
                $trx->tanggal_transaksi
            ),

            'uraian' => 'Permintaan pembayaran dibuat melalui Midtrans Snap. Token pembayaran berhasil dibuat.',

            'kelas' => 'info',
        ]];

        if ($trx->status_pembayaran !== 'pending') {

            $uraian = match ($teksStatus) {

                'Berhasil' => [
                    'Status Changed to Settlement (Berhasil)',
                    'Pembayaran terkonfirmasi oleh Midtrans.',
                    'ok',
                ],

                'Gagal' => [
                    'Status Changed to '
                        . ucfirst($trx->status_pembayaran)
                        . ' (Gagal)',
                    'Pembayaran ditolak atau gagal diproses oleh Midtrans.',
                    'bad',
                ],

                'Kedaluwarsa' => [
                    'Status Changed to Expire (Kedaluwarsa)',
                    'Batas waktu pembayaran telah habis.',
                    'bad',
                ],

                default => [
                    'Status Changed to '
                        . ucfirst($trx->status_pembayaran),
                    'Status pembayaran diperbarui oleh Midtrans.',
                    'bad',
                ],
            };

            $log[] = [
                'judul' => $uraian[0],

                'waktu' => isset($live->settlement_time)
                    ? Carbon::parse(
                        $live->settlement_time,
                        self::TZ
                    )->locale('id')
                        ->translatedFormat('d M, H:i:s')
                        . ' WIB'
                    : $singkat($trx->updated_at),

                'uraian' => $uraian[1],

                'kelas' => $uraian[2],
            ];
        }

        return response()->json([

            'sumber' => $live ? 'midtrans' : 'lokal',

            'kode' => $trx->kodeTransaksi(),

            'order_id' => $trx->order_id_midtrans,

            'reference_id' => $live->transaction_id ?? null,

            'status' => [
                'teks' => $teksStatus,
                'kelas' => $kelasStatus,
                'mentah' => $trx->status_pembayaran,
            ],

            'waktu_dibuat' => isset($live->transaction_time)
                ? $midtrans($live->transaction_time)
                : $lokal($trx->tanggal_transaksi),

            'waktu_selesai' => isset($live->settlement_time)
                ? $midtrans($live->settlement_time)
                : null,

            'fraud' => $live->fraud_status ?? null,

            'pesanan' => [
                'nomor' => $pesanan?->nomorPesanan(),

                'url' => $pesanan
                    ? route(
                        'admin.pesanan.show',
                        $pesanan->id_pesanan
                    )
                    : null,

                'produk' => $produk
                    ? $produk . (
                        $jumlahItem > 1
                            ? ' + ' . ($jumlahItem - 1)
                                . ' item lain'
                            : ''
                    )
                    : null,
            ],

            'pelanggan' => [
                'nama' => $cust->nama_customer ?? '-',

                'kode' => $cust
                    ? 'CUST-' . str_pad(
                        $cust->id_customer,
                        3,
                        '0',
                        STR_PAD_LEFT
                    )
                    : null,

                'email' => $cust->email ?? '-',

                'telepon' => $pesanan->no_hp ?? '-',
            ],

            'metode' => [
                'badge' => $badge,
                'keterangan' => $keterangan,
                'bank' => $bank,
                'nomor_va' => $nomorVa,
                'acquirer' => $live->acquirer ?? null,
            ],

            'total' => (float) $trx->jumlah_bayar,

            'log' => $log,
        ]);
    }

    public function sinkron(PembayaranService $layanan)
    {
        [$dicek, $berubah] =
            $layanan->sinkronTransaksiMenunggu(30);

        if ($dicek === 0) {
            return back()->with(
                'success',
                'Tidak ada transaksi menunggu yang perlu diperiksa.'
            );
        }

        return back()->with(
            'success',
            "Pemeriksaan selesai: {$dicek} transaksi dicek, {$berubah} berubah status."
        );
    }

    public function unduh(Request $r)
    {
        // Data CSV mengikuti ringkasan transaksi pada tabel.
        $daftar = $this->kueri($r)
            ->orderByDesc('tanggal_transaksi')
            ->get();

        if ($daftar->isEmpty()) {
            return back()->with(
                'error',
                'Data tidak ditemukan.'
            );
        }

        // Cegah rumus Excel pada sel teks
        $aman = fn ($v) =>
            preg_match('/^[=+\-@\t\r]/', (string) $v)
                ? "'" . $v
                : $v;

        return response()->streamDownload(
            function () use ($daftar, $aman) {

                $out = fopen('php://output', 'w');

                fwrite($out, "\xEF\xBB\xBF");

                fputcsv($out, [
                    'No',
                    'ID Transaksi',
                    'Order ID Midtrans',
                    'Nomor Pesanan',
                    'Nama Pelanggan',
                    'Email',
                    'Tanggal',
                    'Metode Pembayaran',
                    'Jumlah (IDR)',
                    'Status',
                ]);

                foreach ($daftar as $i => $t) {

                    $p = $t->pesanan;
                    $c = $p?->customer;

                    $metode = Transaksi::labelMetode(
                        $t->metode_pembayaran
                    );

                    fputcsv($out, [
                        $i + 1,

                        $t->kodeTransaksi(),

                        $t->order_id_midtrans,

                        $p?->nomorPesanan() ?? '-',

                        $aman($c->nama_customer ?? '-'),

                        $aman($c->email ?? '-'),

                        $t->tanggal_transaksi
                            ->copy()
                            ->timezone(self::TZ)
                            ->format('Y-m-d H:i:s'),

                        $metode[1] ?: $metode[0],

                        (int) $t->jumlah_bayar,

                        Transaksi::labelStatusDari(
                            $t->status_pembayaran
                        )[0],
                    ]);
                }

                fclose($out);
            },
            'rekap-transaksi-'
                . now()->format('Ymd-His')
                . '.csv',
            [
                'Content-Type' => 'text/csv; charset=UTF-8'
            ]
        );
    }

    private function kueri(Request $r)
    {
        $q = trim((string) $r->q);

        $dari = $this->tanggal($r->dari);

        $sampai = $this->tanggal($r->sampai);

        $kelompok =
            Transaksi::KELOMPOK_STATUS[$r->status] ?? null;

        // Filter diterapkan pada ringkasan transaksi,
        // bukan seluruh percobaan pembayaran.
        return $this->ringkasanTransaksi()
            ->with('pesanan.customer')

            ->when($q !== '', function ($w) use ($q) {

                $w->where(function ($x) use ($q) {

                    $x->where(
                        'order_id_midtrans',
                        'like',
                        "%{$q}%"
                    )

                    ->orWhereHas(
                        'pesanan',
                        function ($p) use ($q) {

                            $p->where(
                                function ($y) use ($q) {

                                    // Pencarian nomor pesanan
                                    if (
                                        preg_match(
                                            '/(\d+)$/',
                                            $q,
                                            $m
                                        )
                                    ) {
                                        $y->where(
                                            'id_pesanan',
                                            (int) $m[1]
                                        );
                                    }

                                    $y->orWhereHas(
                                        'customer',
                                        function ($c) use ($q) {

                                            $c->where(
                                                function ($z) use ($q) {

                                                    $z->where(
                                                        'nama_customer',
                                                        'like',
                                                        "%{$q}%"
                                                    )
                                                    ->orWhere(
                                                        'email',
                                                        'like',
                                                        "%{$q}%"
                                                    );
                                                }
                                            );
                                        }
                                    );

                                    // Pencarian berdasarkan
                                    // ID transaksi sebelumnya.
                                    $y->orWhereHas(
                                        'transaksi',
                                        function ($t) use ($q) {

                                            $t->where(
                                                'order_id_midtrans',
                                                'like',
                                                "%{$q}%"
                                            );
                                        }
                                    );
                                }
                            );
                        }
                    );
                });
            })

            ->when(
                $dari,
                fn ($w, $v) => $w->whereDate(
                    'tanggal_transaksi',
                    '>=',
                    $v
                )
            )

            ->when(
                $sampai,
                fn ($w, $v) => $w->whereDate(
                    'tanggal_transaksi',
                    '<=',
                    $v
                )
            )

            ->when(
                $kelompok,
                fn ($w, $v) => $w->whereIn(
                    'status_pembayaran',
                    $v
                )
            );
    }

    private function tanggal($v): ?string
    {
        return preg_match(
            '/^\d{4}-\d{2}-\d{2}$/',
            (string) $v
        )
            ? $v
            : null;
    }
}