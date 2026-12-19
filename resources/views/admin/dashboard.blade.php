@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
@php
    $badge = [
        'Menunggu Penawaran' => 'b-warn', 'Penawaran Dikirim' => 'b-warn', 'Negosiasi' => 'b-warn',
        'Menunggu Pembayaran' => 'b-warn', 'Sudah Dibayar' => 'b-info', 'Diproses' => 'b-info',
        'Dikerjakan' => 'b-info', 'Dikirim' => 'b-info', 'Selesai' => 'b-ok', 'Dibatalkan' => 'b-bad',
    ];
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

<section class="card hero">
    <div>
        <h1>Selamat Datang, {{ auth('admin')->user()->nama_admin }}</h1>
        <p>Ringkasan performa operasional fabrikasi &amp; pemasangan aluminium kaca hari ini.</p>
    </div>
    <span class="chip"><i class="bi bi-calendar3"></i> {{ $periode }}</span>
</section>

<div class="stats">
    @foreach ($stat as $s)
        <div class="card stat">
            <div class="stat-top"><span>{{ $s['label'] }}</span><i class="bi {{ $s['icon'] }}"></i></div>
            <div class="stat-val">{{ $s['nilai'] }}</div>
            <div class="stat-sub">{{ $s['sub'] }}</div>
        </div>
    @endforeach
</div>

<div class="grid-2">
    <section class="card box">
        <h3>Grafik Pendapatan</h3>
        <p class="sub">Pendapatan dari transaksi lunas (6 bulan terakhir)</p>
        <div class="bars">
            @foreach ($grafik as $g)
                <div class="bar-col">
                    <div class="bar-wrap">
                        <div class="bar" style="height: {{ $g['persen'] }}%" title="{{ $rp($g['total']) }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="bar-labels">
            @foreach ($grafik as $g)
                <span class="{{ $loop->last ? 'on' : '' }}">{{ $g['label'] }}</span>
            @endforeach
        </div>
        <div class="note">
            <span><i class="bi bi-graph-up-arrow"></i> Pendapatan bulan ini</span>
            <span>{{ $rp($pendapatanBulanIni) }}</span>
        </div>
    </section>

    <section class="card box">
        <h3>Ringkasan Distribusi &amp; Status</h3>
        <p class="sub">Proporsi beban siklus pesanan berjalan</p>
        <div class="donut" style="background: {{ $gradient }}">
            <div class="donut-in"><strong>{{ $total }}</strong><small>TOTAL PESANAN</small></div>
        </div>
        <div class="legend">
            @foreach ($distribusi as $d)
                <div>
                    <i style="background: {{ $d['warna'] }}"></i> {{ $d['label'] }}
                    <em>{{ $d['jumlah'] }} &nbsp; {{ $d['persen'] }}%</em>
                </div>
            @endforeach
        </div>
    </section>
</div>

<section class="card">
    <div class="table-head">
        <div>
            <h3>Pesanan Terbaru</h3>
            <p class="sub" style="margin:0">Monitoring antrean pesanan instalasi dan fabrikasi</p>
        </div>
        <a href="{{ route('admin.pesanan.index') }}" class="link">Buka Antrean Lengkap <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr><th>No. Pesanan</th><th>Pelanggan &amp; Item</th><th>Tanggal</th><th>Total Harga</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($pesananTerbaru as $p)
                    @php
                        $nama = $p->customer->nama_customer ?? '-';
                        $inisial = strtoupper(collect(explode(' ', $nama))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
                        $item = $p->detailPesanan->first()?->produk?->nama_produk ?? $p->kustomisasi?->produk?->nama_produk ?? '-';
                    @endphp
                    <tr>
                        <td><a href="{{ route('admin.pesanan.show', $p->id_pesanan) }}" class="link">{{ $p->nomorPesanan() }}</a></td>
                        <td>
                            <div class="cust">
                                <span class="ini">{{ $inisial }}</span>
                                <div><strong>{{ $nama }}</strong><small>{{ $item }}</small></div>
                            </div>
                        </td>
                        <td>{{ $p->tanggal_pesanan->format('d/m/Y') }}</td>
                        <td>{!! $p->total_harga !== null ? '<strong>' . $rp($p->total_harga) . '</strong>' : '<span style="color:#6b7280">Menunggu Penawaran</span>' !!}</td>
                        <td><span class="badge {{ $badge[$p->status_pesanan] ?? 'b-gray' }}">{{ $p->status_pesanan }}</span></td>
                        <td style="text-align:right"><a href="{{ route('admin.pesanan.show', $p->id_pesanan) }}" class="btn btn-white" style="padding:6px 12px;font-size:12px">Lihat Detail <i class="bi bi-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:#6b7280;padding:32px">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="tbl-foot"><span>Menampilkan {{ $pesananTerbaru->count() }} pesanan terbaru dari total {{ $stat[2]['nilai'] }} pesanan</span></div>
</section>
@endsection