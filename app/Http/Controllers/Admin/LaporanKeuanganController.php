<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class LaporanKeuanganController extends Controller
{
    /**
     * Menampilkan halaman laporan keuangan beserta filter periode, grafik, dan rekap harian.
     */
    public function tampilLaporan(Request $request): View|RedirectResponse
    {
        $periode = $this->validasiPeriode($request);
        if ($periode instanceof RedirectResponse) {
            return $periode;
        }

        [$tanggal_mulai, $tanggal_akhir, $mulaiCarbon, $akhirCarbon] = $periode;

        $transaksi = Transaksi::ambilLaporanPeriode($tanggal_mulai, $tanggal_akhir);
        $ringkasan = Transaksi::hitungRingkasanLaporan($transaksi);
        $rekapHarian = Transaksi::ambilRekapHarian($transaksi);

        $pesan_error = $transaksi->isEmpty() ? 'data tidak ditemukan' : null;

        // Data grafik batang (urutan kronologis lama -> baru, maksimal 10 titik agar rapi)
        $rekapGrafik = $rekapHarian->sortBy('tanggal')->values();
        if ($rekapGrafik->count() > 10) {
            $rekapGrafik = $rekapGrafik->slice(-10)->values();
        }

        $maksPendapatan = (float) ($rekapGrafik->max('pendapatan') ?? 0);
        $skalaAtas = $this->hitungSkalaAtas($maksPendapatan);

        $grafik = $rekapGrafik->map(function ($baris) use ($skalaAtas) {
            return [
                'label' => $baris->tanggal_carbon->copy()->locale('id')->translatedFormat('d M'),
                'pendapatan' => $baris->pendapatan,
                'persen' => $skalaAtas > 0 ? round(($baris->pendapatan / $skalaAtas) * 100, 1) : 0,
            ];
        })->all();

        $sumbuY = [
            $this->formatSingkat($skalaAtas),
            $this->formatSingkat($skalaAtas * 2 / 3),
            $this->formatSingkat($skalaAtas / 3),
            '0',
        ];

        // Pagination manual untuk tabel rekap harian (10 baris per halaman)
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $rekapPaginator = new LengthAwarePaginator(
            $rekapHarian->forPage($currentPage, $perPage)->values(),
            $rekapHarian->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $labelPeriode = $mulaiCarbon->copy()->locale('id')->translatedFormat('d M')
            . ' – '
            . $akhirCarbon->copy()->locale('id')->translatedFormat('d M Y');

        return view('admin.laporan.index', [
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_akhir' => $tanggal_akhir,
            'label_periode' => $labelPeriode,
            'ringkasan' => $ringkasan,
            'grafik' => $grafik,
            'sumbu_y' => $sumbuY,
            'rekap' => $rekapPaginator,
            'pesan_error' => $pesan_error,
        ]);
    }

    /**
     * Menampilkan halaman khusus cetak / simpan PDF laporan keuangan.
     */
    public function cetakLaporan(Request $request): View|RedirectResponse
    {
        $periode = $this->validasiPeriode($request);
        if ($periode instanceof RedirectResponse) {
            return $periode;
        }

        [$tanggal_mulai, $tanggal_akhir, $mulaiCarbon, $akhirCarbon] = $periode;

        $transaksi = Transaksi::ambilLaporanPeriode($tanggal_mulai, $tanggal_akhir);
        $ringkasan = Transaksi::hitungRingkasanLaporan($transaksi);
        $rekapHarian = Transaksi::ambilRekapHarian($transaksi);

        $labelPeriode = $mulaiCarbon->copy()->locale('id')->translatedFormat('d M Y')
            . ' – '
            . $akhirCarbon->copy()->locale('id')->translatedFormat('d M Y');

        return view('admin.laporan.cetak', [
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_akhir' => $tanggal_akhir,
            'label_periode' => $labelPeriode,
            'ringkasan' => $ringkasan,
            'rekap' => $rekapHarian,
            'transaksi' => $transaksi,
            'dicetak_pada' => now()->locale('id')->translatedFormat('d F Y, H:i'),
            'pesan_error' => $transaksi->isEmpty() ? 'data tidak ditemukan' : null,
        ]);
    }

    /**
     * Memvalidasi parameter tanggal_mulai dan tanggal_akhir dari query string.
     */
    private function validasiPeriode(Request $request): array|RedirectResponse
    {
        $defaultMulai = now()->startOfMonth()->toDateString();
        $defaultAkhir = now()->toDateString();

        $tanggal_mulai = (string) $request->query('tanggal_mulai', $defaultMulai);
        $tanggal_akhir = (string) $request->query('tanggal_akhir', $defaultAkhir);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_akhir)) {
            return redirect()
                ->route('admin.laporan.index')
                ->with('error', 'Format tanggal periode tidak valid.');
        }

        $mulaiCarbon = Carbon::createFromFormat('Y-m-d', $tanggal_mulai)->startOfDay();
        $akhirCarbon = Carbon::createFromFormat('Y-m-d', $tanggal_akhir)->endOfDay();

        if ($akhirCarbon->lt($mulaiCarbon)) {
            return redirect()
                ->route('admin.laporan.index')
                ->with('error', 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.');
        }

        return [$tanggal_mulai, $tanggal_akhir, $mulaiCarbon, $akhirCarbon];
    }

    private function hitungSkalaAtas(float $maks): float
    {
        if ($maks <= 0) {
            return 12000000;
        }
        if ($maks >= 1000000) {
            $juta = ceil($maks / 1000000);
            $step = max(3, (int) ceil($juta / 3) * 3);
            return $step * 1000000;
        }

        return max(300000, ceil($maks / 300000) * 300000);
    }

    private function formatSingkat(float $nilai): string
    {
        if ($nilai <= 0) {
            return '0';
        }
        if ($nilai >= 1000000) {
            $juta = $nilai / 1000000;
            return (fmod($juta, 1) === 0.0 ? number_format($juta, 0) : number_format($juta, 1, ',', '.')) . 'jt';
        }
        if ($nilai >= 1000) {
            return number_format($nilai / 1000, 0) . 'rb';
        }

        return (string) round($nilai);
    }
}