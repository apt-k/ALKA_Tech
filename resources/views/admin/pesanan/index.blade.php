@extends('layouts.admin')
@section('title', 'Pengelolaan Pesanan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-pesanan.css') }}">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $adaFilter = request()->hasAny(['q', 'status', 'jenis', 'dari', 'sampai']);
@endphp

<div class="page-head">
    <div>
        <div class="crumbs">Admin &rsaquo; <b>Pengelolaan Pesanan</b></div>
        <h1>Pengelolaan Pesanan</h1>
        <p class="sub">Kelola alur transaksi pesanan fabrikasi aluminium &amp; kaca, pantau penawaran kustom, dan update status pengerjaan.</p>
    </div>
    <span class="chip"><i class="bi bi-folder2-open"></i> Total: {{ $total }} Pesanan</span>
</div>

<form method="GET" action="{{ route('admin.pesanan.index') }}" class="card po-filter">
    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif

    <div class="po-search-row">
        <label class="search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama pelanggan atau nomor pesanan...">
        </label>
        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
        <button type="button" class="btn btn-ghost" id="toggleFilter"><i class="bi bi-sliders"></i> Filter Lanjutan</button>
    </div>

    <div class="po-adv" id="advFilter" @if (! request()->hasAny(['jenis', 'dari', 'sampai'])) hidden @endif>
        <div>
            <label for="jenis">Jenis Pesanan</label>
            <select id="jenis" name="jenis">
                <option value="">Semua jenis</option>
                <option value="Standar" @selected(request('jenis') === 'Standar')>Standar</option>
                <option value="Kustom" @selected(request('jenis') === 'Kustom')>Kustom</option>
            </select>
        </div>
        <div>
            <label for="dari">Tanggal dari</label>
            <input id="dari" type="date" name="dari" value="{{ request('dari') }}">
        </div>
        <div>
            <label for="sampai">Tanggal sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}">
        </div>
    </div>
</form>

<div class="po-tabs">
    <a href="{{ route('admin.pesanan.index', request()->except(['status', 'page'])) }}"
       class="po-tab {{ request('status') ? '' : 'on' }}">Semua <span>{{ $total }}</span></a>
    @foreach ($daftarStatus as $s)
        <a href="{{ route('admin.pesanan.index', ['status' => $s] + request()->except(['status', 'page'])) }}"
           class="po-tab {{ request('status') === $s ? 'on' : '' }}">{{ $s }} <span>{{ $hitung[$s] ?? 0 }}</span></a>
    @endforeach
</div>

<section class="card">
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nomor Pesanan</th><th>Nama Pelanggan</th><th>Tanggal Pesanan</th>
                    <th>Jenis Pesanan</th><th>Total Harga</th><th>Status Pengerjaan</th><th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $p)
                    @php
                        [$kb, $ki] = $p->kelasBadgeAdmin();
                        $kustom = $p->jenis_pesanan === 'Kustom';
                    @endphp
                    <tr>
                        <td><a href="{{ route('admin.pesanan.show', $p->id_pesanan) }}" class="link">{{ $p->nomorPesanan() }}</a></td>
                        <td>
                            <b>{{ $p->customer->nama_customer ?? '-' }}</b>
                            <small class="po-sub">{{ $p->customer->email ?? '-' }} &bull; {{ $p->no_hp }}</small>
                        </td>
                        <td>{{ $p->tanggal_pesanan->copy()->locale('id')->translatedFormat('d M Y') }}</td>
                        <td><span class="badge {{ $kustom ? 'b-info' : 'b-gray' }}">&bull; {{ $p->jenis_pesanan }}</span></td>
                        <td class="price">
                            @if ($p->total_harga !== null)
                                {{ $rp((float) $p->total_harga + (float) $p->ongkir) }}
                            @else
                                <span class="po-sub">Menunggu penawaran</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $kb }}"><i class="bi {{ $ki }}"></i> {{ $p->status_pesanan }}</span></td>
                        <td style="text-align:right">
                            <a href="{{ route('admin.pesanan.show', $p->id_pesanan) }}" class="btn btn-ghost" style="padding:7px 14px;font-size:13px">
                                <i class="bi bi-eye"></i> Lihat Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#6b7280;padding:44px">
                            {{ $adaFilter ? 'Pesanan tidak ditemukan.' : 'Belum ada pesanan.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="tbl-foot">
        <span>Menampilkan {{ $pesanan->firstItem() ?? 0 }}-{{ $pesanan->lastItem() ?? 0 }} dari {{ $pesanan->total() }} pesanan</span>

        @if ($pesanan->hasPages())
            <div class="pager">
                @if ($pesanan->onFirstPage())
                    <span class="off">&lsaquo;</span>
                @else
                    <a href="{{ $pesanan->previousPageUrl() }}">&lsaquo;</a>
                @endif

                @foreach ($pesanan->getUrlRange(max(1, $pesanan->currentPage() - 2), min($pesanan->lastPage(), $pesanan->currentPage() + 2)) as $page => $url)
                    <a href="{{ $url }}" class="{{ $page == $pesanan->currentPage() ? 'on' : '' }}">{{ $page }}</a>
                @endforeach

                @if ($pesanan->hasMorePages())
                    <a href="{{ $pesanan->nextPageUrl() }}">&rsaquo;</a>
                @else
                    <span class="off">&rsaquo;</span>
                @endif
            </div>
        @endif
    </div>
</section>

<div class="po-stats">
    <div class="card po-stat">
        <span class="ic blue"><i class="bi bi-gear-wide-connected"></i></span>
        <div>
            <small>FABRIKASI AKTIF</small>
            <b>{{ $stat['aktif'] }} Pesanan Pengerjaan</b>
            <em>Status Diproses dan Dikerjakan</em>
        </div>
    </div>
    <div class="card po-stat">
        <span class="ic amber"><i class="bi bi-calculator"></i></span>
        <div>
            <small>MENUNGGU ESTIMATOR</small>
            <b>{{ $stat['menunggu'] }} Permintaan</b>
            <em>Pesanan kustom menunggu penawaran harga</em>
        </div>
    </div>
    <div class="card po-stat">
        <span class="ic green"><i class="bi bi-patch-check"></i></span>
        <div>
            <small>PESANAN SELESAI BULAN INI</small>
            <b>{{ $stat['selesai'] }} Pesanan</b>
            <em class="blue">{{ $rp($stat['nilai']) }} terakuisisi</em>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('toggleFilter').addEventListener('click', function () {
        const adv = document.getElementById('advFilter');
        adv.hidden = !adv.hidden;
    });
</script>
@endpush