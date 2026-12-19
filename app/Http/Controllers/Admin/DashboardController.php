<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Transaksi;

class DashboardController extends Controller
{
    private const LUNAS = ['settlement', 'capture'];

    public function index()
    {
        $bulanPendek = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $bulanPanjang = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $sekarang = now();
        $periode = $bulanPanjang[$sekarang->month - 1] . ' ' . $sekarang->year;

        $pendapatan = Transaksi::whereIn('status_pembayaran', self::LUNAS)->sum('jumlah_bayar');
        $pendapatanBulanIni = $this->pendapatanBulan($sekarang);

        $dalamProses = Pesanan::whereIn('status_pesanan', ['Menunggu Pembayaran', 'Sudah Dibayar', 'Diproses', 'Dikerjakan', 'Dikirim'])->count();
        $lunas = Transaksi::whereIn('status_pembayaran', self::LUNAS)->count();

        $stat = [
            ['label' => 'Total Produk', 'icon' => 'bi-box-seam', 'nilai' => Produk::count(), 'sub' => 'Item terdaftar di katalog'],
            ['label' => 'Total Pelanggan', 'icon' => 'bi-people', 'nilai' => Customer::count(), 'sub' => 'Pelanggan terdaftar'],
            ['label' => 'Total Pesanan', 'icon' => 'bi-clipboard-check', 'nilai' => Pesanan::count(), 'sub' => $dalamProses . ' pesanan dalam proses'],
            ['label' => 'Total Transaksi', 'icon' => 'bi-receipt', 'nilai' => Transaksi::count(), 'sub' => $lunas . ' lunas'],
            ['label' => 'Total Pendapatan', 'icon' => 'bi-wallet2', 'nilai' => $this->ringkas($pendapatan), 'sub' => 'Dari transaksi lunas'],
        ];

        // Grafik 6 bulan terakhir
        $grafik = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = $sekarang->copy()->startOfMonth()->subMonths($i);
            $grafik[] = ['label' => $bulanPendek[$bulan->month - 1], 'total' => $this->pendapatanBulan($bulan)];
        }
        $maks = max(array_column($grafik, 'total')) ?: 1;
        foreach ($grafik as &$g) {
            $g['persen'] = round($g['total'] / $maks * 100);
        }
        unset($g);

        // Distribusi status
        $distribusi = [
            ['label' => 'Pesanan Selesai', 'warna' => '#16a34a', 'jumlah' => Pesanan::where('status_pesanan', 'Selesai')->count()],
            ['label' => 'Sedang Diproses', 'warna' => '#2563eb', 'jumlah' => Pesanan::whereIn('status_pesanan', ['Sudah Dibayar', 'Diproses', 'Dikerjakan', 'Dikirim'])->count()],
            ['label' => 'Menunggu Penawaran / Pembayaran', 'warna' => '#d97706', 'jumlah' => Pesanan::whereIn('status_pesanan', ['Menunggu Penawaran', 'Penawaran Dikirim', 'Negosiasi', 'Menunggu Pembayaran'])->count()],
            ['label' => 'Dibatalkan', 'warna' => '#dc2626', 'jumlah' => Pesanan::where('status_pesanan', 'Dibatalkan')->count()],
        ];
        $total = array_sum(array_column($distribusi, 'jumlah'));
        $stops = [];
        $acc = 0;
        foreach ($distribusi as &$d) {
            $d['persen'] = $total ? round($d['jumlah'] / $total * 100, 1) : 0;
            $stops[] = "{$d['warna']} {$acc}% " . ($acc + $d['persen']) . '%';
            $acc += $d['persen'];
        }
        unset($d);
        $gradient = $total ? 'conic-gradient(' . implode(', ', $stops) . ')' : '#e5e7eb';

        $pesananTerbaru = Pesanan::with(['customer', 'detailPesanan.produk', 'kustomisasi.produk'])
            ->orderByDesc('tanggal_pesanan')->take(4)->get();

        return view('admin.dashboard', compact(
            'periode', 'stat', 'grafik', 'distribusi', 'total', 'gradient', 'pesananTerbaru', 'pendapatanBulanIni'
        ));
    }

    private function pendapatanBulan($tanggal): float
    {
        return (float) Transaksi::whereIn('status_pembayaran', self::LUNAS)
            ->whereYear('tanggal_transaksi', $tanggal->year)
            ->whereMonth('tanggal_transaksi', $tanggal->month)
            ->sum('jumlah_bayar');
    }

    private function ringkas($n): string
    {
        if ($n >= 1e9) return 'Rp' . str_replace('.', ',', round($n / 1e9, 1)) . 'M';
        if ($n >= 1e6) return 'Rp' . str_replace('.', ',', round($n / 1e6, 1)) . 'jt';
        return 'Rp' . number_format($n, 0, ',', '.');
    }
}

