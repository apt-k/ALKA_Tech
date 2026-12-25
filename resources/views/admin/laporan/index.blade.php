@extends('layouts.admin')
@section('title', 'Laporan Keuangan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-laporan.css') }}">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $persen = $ringkasan['total_lunas'] > 0 ? $ringkasan['persen_standar'] : 0;
    $donutBg = $ringkasan['total_lunas'] > 0
        ? "conic-gradient(#2563eb 0% {$persen}%, #d97706 {$persen}% 100%)"
        : "conic-gradient(#e5e7eb 0% 100%)";
@endphp

<div class="page-head">
    <div>
        <div class="crumbs">Admin / <b>Laporan Keuangan</b></div>
        <h1>Laporan Keuangan</h1>
    </div>
</div>

{{-- Filter Periode & Tombol Cetak --}}
<form method="GET" action="{{ route('admin.laporan.index') }}" class="card lk-filter">
    <div class="lk-filter-left">
        <div class="lk-field">
            <label for="tanggal_mulai">Tanggal Mulai</label>
            <input
                type="date"
                id="tanggal_mulai"
                name="tanggal_mulai"
                class="lk-date"
                value="{{ $tanggal_mulai }}"
                required
            >
        </div>

        <div class="lk-field">
            <label for="tanggal_akhir">Tanggal Akhir</label>
            <input
                type="date"
                id="tanggal_akhir"
                name="tanggal_akhir"
                class="lk-date"
                value="{{ $tanggal_akhir }}"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary lk-btn-tampil">Tampilkan</button>
    </div>

    <a
        href="{{ route('admin.laporan.cetak', ['tanggal_mulai' => $tanggal_mulai, 'tanggal_akhir' => $tanggal_akhir]) }}"
        target="_blank"
        class="btn btn-white lk-btn-cetak"
    >
        <i class="bi bi-printer"></i> Cetak Laporan
    </a>
</form>

{{-- Ringkasan 2 KPI Card --}}
<section class="lk-stats">
    <div class="card lk-stat">
        <div>
            <small>Total Pendapatan</small>
            <strong>{{ $rp($ringkasan['total_pendapatan']) }}</strong>
        </div>
        <span class="lk-stat-ico"><i class="bi bi-credit-card"></i></span>
    </div>

    <div class="card lk-stat">
        <div>
            <small>Transaksi Lunas</small>
            <strong>{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</strong>
        </div>
        <span class="lk-stat-ico"><i class="bi bi-check-circle"></i></span>
    </div>
</section>

{{-- Grafik Pendapatan & Ringkasan Distribusi --}}
<section class="lk-grid">
    <div class="card box">
        <div class="lk-card-head">
            <div>
                <h3>Grafik Pendapatan Periode</h3>
                <p>{{ $label_periode }}</p>
            </div>
            <span class="lk-pill">Dalam Rupiah (Rp)</span>
        </div>

        @if (count($grafik) > 0)
            <div class="lk-chart-wrap">
                <div class="lk-y-axis">
                    @foreach ($sumbu_y as $tick)
                        <span>{{ $tick }}</span>
                    @endforeach
                </div>
                <div class="lk-plot">
                    @foreach ($grafik as $g)
                        <div class="lk-bar-col" title="{{ $g['label'] }}: {{ $rp($g['pendapatan']) }}">
                            <div class="lk-bar" style="height: {{ $g['persen'] }}%"></div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="lk-x-axis">
                <div></div>
                <div class="lk-x-labels">
                    @foreach ($grafik as $g)
                        <span>{{ $g['label'] }}</span>
                    @endforeach
                </div>
            </div>
        @else
            <div class="lk-empty" style="padding: 58px 16px;">
                <i class="bi bi-bar-chart"></i>
                <strong>{{ $pesan_error ?? 'data tidak ditemukan' }}</strong>
                <span>Belum ada pendapatan pada periode ini.</span>
            </div>
        @endif
    </div>

    <div class="card box">
        <div class="lk-card-head" style="margin-bottom: 14px;">
            <div>
                <h3>Ringkasan Transaksi</h3>
                <p>Distribusi transaksi lunas</p>
            </div>
        </div>

        <div class="lk-donut" style="background: {{ $donutBg }}">
            <div class="lk-donut-in">
                <strong>{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</strong>
                <small>TOTAL LUNAS</small>
            </div>
        </div>

        <div class="lk-legend">
            <div class="lk-legend-row">
                <span class="lk-legend-label">
                    <i class="lk-legend-dot" style="background: #2563eb"></i>
                    Pesanan Standar
                </span>
                <b>{{ number_format($ringkasan['jumlah_standar'], 0, ',', '.') }}</b>
            </div>
            <div class="lk-legend-row">
                <span class="lk-legend-label">
                    <i class="lk-legend-dot" style="background: #d97706"></i>
                    Pesanan Kustom
                </span>
                <b>{{ number_format($ringkasan['jumlah_kustom'], 0, ',', '.') }}</b>
            </div>
        </div>
    </div>
</section>

{{-- Tabel Rekap Pendapatan --}}
<section class="card">
    <div class="table-head">
        <h3>Rekap Pendapatan &mdash; {{ $label_periode }}</h3>
    </div>

    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jumlah Transaksi Lunas</th>
                    <th>Pendapatan</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekap as $row)
                    <tr>
                        <td>{{ $row->tanggal_carbon->copy()->locale('id')->translatedFormat('d M Y') }}</td>
                        <td>{{ number_format($row->jumlah_lunas, 0, ',', '.') }}</td>
                        <td class="price">{{ $rp($row->pendapatan) }}</td>
                        <td style="color: var(--muted);">{{ $row->keterangan }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="lk-empty">
                                <i class="bi bi-receipt"></i>
                                <strong>{{ $pesan_error ?? 'data tidak ditemukan' }}</strong>
                                <span>Tidak ada transaksi lunas pada rentang tanggal yang dipilih.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse

                @if ($rekap->total() > 0)
                    <tr class="lk-total-row">
                        <td>Total</td>
                        <td>{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</td>
                        <td>{{ $rp($ringkasan['total_pendapatan']) }}</td>
                        <td>Pembayaran lunas</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="tbl-foot">
        <span>Rekap periode terpilih ({{ $rekap->total() }} hari bertransaksi)</span>
        @if ($rekap->hasPages())
            @include('admin.partials.pagination', ['paginator' => $rekap])
        @else
            <span>Halaman 1</span>
        @endif
    </div>
</section>
@endsection