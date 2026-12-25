<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\Penawaran;
use App\Service\PembayaranService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PesananController extends Controller
{
    private const DAFTAR_STATUS = [
        'Menunggu Penawaran',
        'Penawaran Dikirim',
        'Negosiasi',
        'Menunggu Pembayaran',
        'Sudah Dibayar',
        'Diproses',
        'Dikerjakan',
        'Dikirim',
        'Selesai',
        'Dibatalkan',
    ];

    public function index(Request $r)
    {
        $q = trim((string) $r->q);

        $status = in_array(
            $r->status,
            self::DAFTAR_STATUS,
            true
        ) ? $r->status : null;

        $jenis = in_array(
            $r->jenis,
            ['Standar', 'Kustom'],
            true
        ) ? $r->jenis : null;

        $tgl = fn ($v) => preg_match(
            '/^\d{4}-\d{2}-\d{2}$/',
            (string) $v
        ) ? $v : null;

        $dari = $tgl($r->dari);
        $sampai = $tgl($r->sampai);

        $pesanan = Pesanan::with('customer')
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->whereHas('customer', function ($c) use ($q) {
                        $c->where(function ($y) use ($q) {
                            $y->where(
                                'nama_customer',
                                'like',
                                "%{$q}%"
                            )->orWhere(
                                'email',
                                'like',
                                "%{$q}%"
                            );
                        });
                    });

                    // Pencarian berdasarkan nomor pesanan
                    if (preg_match('/(\d+)$/', $q, $m)) {
                        $x->orWhere(
                            'id_pesanan',
                            (int) $m[1]
                        );
                    }
                });
            })
            ->when(
                $status,
                fn ($w, $v) => $w->where('status_pesanan', $v)
            )
            ->when(
                $jenis,
                fn ($w, $v) => $w->where('jenis_pesanan', $v)
            )
            ->when(
                $dari,
                fn ($w, $v) => $w->whereDate(
                    'tanggal_pesanan',
                    '>=',
                    $v
                )
            )
            ->when(
                $sampai,
                fn ($w, $v) => $w->whereDate(
                    'tanggal_pesanan',
                    '<=',
                    $v
                )
            )
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id_pesanan')
            ->paginate(10)
            ->withQueryString();

        $hitung = Pesanan::select(
            'status_pesanan',
            DB::raw('COUNT(*) as n')
        )
            ->groupBy('status_pesanan')
            ->pluck('n', 'status_pesanan');

        $selesaiBulanIni = Pesanan::where(
            'status_pesanan',
            'Selesai'
        )
            ->whereYear('updated_at', now()->year)
            ->whereMonth('updated_at', now()->month);

        return view('admin.pesanan.index', [
            'pesanan' => $pesanan,
            'hitung' => $hitung,
            'total' => (int) $hitung->sum(),
            'daftarStatus' => self::DAFTAR_STATUS,
            'stat' => [
                'aktif' => (int) (
                    ($hitung['Diproses'] ?? 0)
                    + ($hitung['Dikerjakan'] ?? 0)
                ),

                'menunggu' => (int) (
                    $hitung['Menunggu Penawaran'] ?? 0
                ),

                'selesai' => (clone $selesaiBulanIni)->count(),

                'nilai' => (float) (clone $selesaiBulanIni)
                    ->selectRaw(
                        'COALESCE(SUM(total_harga + ongkir), 0) as t'
                    )
                    ->value('t'),
            ],
        ]);
    }

    public function show($id_pesanan)
    {
        $pesanan = Pesanan::with([
            'customer',
            'admin',
            'transaksi',
            'penawaran',
            'detailPesanan.produk',
            'kustomisasi.produk.kategori',
        ])->find($id_pesanan);

        if (! $pesanan) {
            return redirect()
                ->route('admin.pesanan.index')
                ->with('error', 'Pesanan tidak ditemukan.');
        }

        return view(
            'admin.pesanan.show',
            compact('pesanan')
        );
    }

    public function kirimPenawaran(
        Request $request,
        $id_pesanan
    ) {
        $pesanan = Pesanan::findOrFail($id_pesanan);

        if (
            $pesanan->jenis_pesanan !== 'Kustom'
            || ! in_array(
                $pesanan->status_pesanan,
                ['Menunggu Penawaran', 'Negosiasi'],
                true
            )
        ) {
            return back()->with(
                'error',
                'Penawaran tidak dapat dikirim pada status pesanan ini.'
            );
        }

        $data = $request->validate([
            'harga_final' => [
                'required',
                'numeric',
                'min:1',
            ],

            'estimasi_pengerjaan' => [
                'required',
                'string',
                'max:100',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'harga_final.required' =>
                'harga final harus diisi dengan angka',

            'harga_final.numeric' =>
                'harga final harus diisi dengan angka',

            'harga_final.min' =>
                'harga final harus diisi dengan angka',

            'estimasi_pengerjaan.required' =>
                'estimasi waktu pengerjaan harus diisi',

            'estimasi_pengerjaan.max' =>
                'estimasi waktu pengerjaan maksimal 100 karakter',
        ]);

        DB::transaction(function () use ($pesanan, $data) {
            Penawaran::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'harga_final' => $data['harga_final'],
                'estimasi_pengerjaan' => $data['estimasi_pengerjaan'],
                'catatan' => $data['catatan'] ?? null,
                'status_penawaran' => 'Penawaran Dikirim',
                'tanggal_penawaran' => now(),
            ]);

            $pesanan->update([
                'status_pesanan' => 'Penawaran Dikirim',
                'id_admin' => Auth::guard('admin')->id(),
            ]);
        });

        return redirect()
            ->route('admin.pesanan.index')
            ->with(
                'success',
                'Penawaran berhasil dikirim ke pelanggan.'
            );
    }

    public function setujuiTawaran($id_pesanan)
    {
        $pesanan = Pesanan::with([
            'penawaran',
            'kustomisasi',
        ])->findOrFail($id_pesanan);

        $tawar = $pesanan->penawaran
            ->sortByDesc('id_penawaran')
            ->first();

        if (
            $pesanan->status_pesanan !== 'Negosiasi'
            || ! $tawar
            || $tawar->status_penawaran !== 'Ditawar'
            || $tawar->harga_tawar === null
        ) {
            return back()->with(
                'error',
                'Tidak ada tawaran pelanggan yang dapat disetujui.'
            );
        }

        DB::transaction(function () use ($pesanan, $tawar) {
            $tawar->update([
                'status_penawaran' => 'Disetujui',
            ]);

            $pesanan->update([
                'total_harga' => $tawar->harga_tawar,
                'status_pesanan' => 'Menunggu Pembayaran',
                'id_admin' => Auth::guard('admin')->id(),
            ]);

            if ($pesanan->kustomisasi) {
                DetailPesanan::updateOrCreate(
                    [
                        'id_pesanan' => $pesanan->id_pesanan,
                    ],
                    [
                        'id_produk' => $pesanan->kustomisasi->id_produk,
                        'jumlah' => 1,
                        'harga_satuan' => $tawar->harga_tawar,
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.pesanan.index')
            ->with(
                'success',
                'Tawaran pelanggan disetujui. Pesanan menunggu pembayaran.'
            );
    }

    public function tolakTawaran($id_pesanan)
    {
        $pesanan = Pesanan::with('penawaran')
            ->findOrFail($id_pesanan);

        $tawar = $pesanan->penawaran
            ->sortByDesc('id_penawaran')
            ->first();

        if (
            $pesanan->status_pesanan !== 'Negosiasi'
            || ! $tawar
            || $tawar->status_penawaran !== 'Ditawar'
        ) {
            return back()->with(
                'error',
                'Tidak ada tawaran pelanggan yang dapat ditolak.'
            );
        }

        DB::transaction(function () use ($pesanan, $tawar) {
            $tawar->update([
                'status_penawaran' => 'Ditolak',
            ]);

            $pesanan->update([
                'status_pesanan' => 'Dibatalkan',
                'id_admin' => Auth::guard('admin')->id(),
            ]);
        });

        return redirect()
            ->route('admin.pesanan.index')
            ->with(
                'success',
                'Tawaran pelanggan ditolak. Pesanan dibatalkan.'
            );
    }

    public function ubahStatus(
        Request $request,
        $id_pesanan,
        PembayaranService $pembayaran
    ) {
        $request->validate([
            'status' => ['required', 'string'],
        ], [
            'status.required' => 'status baru harus dipilih',
        ]);

        return DB::transaction(function () use (
            $request,
            $id_pesanan,
            $pembayaran
        ) {
            $pesanan = Pesanan::where(
                'id_pesanan',
                $id_pesanan
            )
                ->lockForUpdate()
                ->firstOrFail();

            $pesanan->load('transaksi');

            $pilihan = collect(
                $pesanan->opsiStatusAdmin()
            )->firstWhere(
                'status',
                $request->status
            );

            if (! $pilihan || $pilihan['aktif']) {
                return back()->with(
                    'error',
                    'Pilih status baru yang berbeda dari status saat ini.'
                );
            }

            if ($pilihan['terkunci']) {
                return back()->with(
                    'error',
                    'pesanan belum dibayar'
                );
            }

            // Pembatalan pesanan oleh admin
            if ($pilihan['status'] === 'Dibatalkan') {

                // Pesanan yang telah dibayar tidak dibatalkan
                // melalui mekanisme pembatalan tagihan.
                if (in_array(
                    $pesanan->status_pesanan,
                    Pesanan::TAHAP_PRODUKSI,
                    true
                )) {
                    return back()->with(
                        'error',
                        'Pesanan yang sudah dibayar tidak dapat dibatalkan melalui proses ini.'
                    );
                }

                // Membatalkan seluruh tagihan aktif di Midtrans
                [$berhasil, $pesan] = $pembayaran
                    ->batalkanPembayaran($pesanan);

                if (! $berhasil) {
                    return back()->with(
                        'error',
                        $pesan
                    );
                }

                // Pesanan dibatalkan setelah tagihan aktif
                // dipastikan sudah tidak dapat dibayar.
                $pesanan->update([
                    'status_pesanan' => 'Dibatalkan',
                    'id_admin' => Auth::guard('admin')->id(),
                ]);

                return redirect()
                    ->route('admin.pesanan.index')
                    ->with(
                        'success',
                        'Pesanan berhasil dibatalkan dan tagihan pembayaran aktif telah dihentikan.'
                    );
            }

            // Perubahan status selain pembatalan
            $pesanan->update([
                'status_pesanan' => $pilihan['status'],
                'id_admin' => Auth::guard('admin')->id(),
            ]);

            return redirect()
                ->route('admin.pesanan.index')
                ->with(
                    'success',
                    'Status pesanan berhasil diperbarui.'
                );
        });
    }
}