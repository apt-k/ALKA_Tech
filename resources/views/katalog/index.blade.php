@extends('layouts.app')
@section('title', 'Katalog Produk')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kategoriAktif = $kategori->firstWhere('id_kategori', request('kategori'));
@endphp

<div class="wrap">
    <section class="hero">
        <div>
            <div class="eyebrow"><i class="dot"></i> Koleksi Presisi Furnitur</div>
            <h1>Katalog Produk</h1>
            <p>Mebel aluminium &amp; kaca berkualitas tinggi dengan ukuran standar dan opsi kustomisasi presisi untuk interior kontemporer.</p>
        </div>
        <div class="hero-pill">
            <span><i class="bi bi-patch-check"></i> Grade A Aluminium</span>
            <i class="sep"></i>
            <span><i class="bi bi-sliders"></i> Bisa Kustom Ukuran</span>
        </div>
    </section>

    <form method="GET" action="{{ route('katalog.index') }}" class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari produk yang kamu minati">
        @if (request('kategori'))<input type="hidden" name="kategori" value="{{ request('kategori') }}">@endif
        <button type="submit" class="btn btn-navy">Cari</button>
    </form>

    <div class="filter-row">
        <div class="chips">
            <a href="{{ route('katalog.index', request()->only('q')) }}" class="chip {{ request('kategori') ? '' : 'on' }}">Semua</a>
            @foreach ($kategori as $k)
                <a href="{{ route('katalog.index', ['kategori' => $k->id_kategori] + request()->only('q')) }}"
                   class="chip {{ request('kategori') == $k->id_kategori ? 'on' : '' }}">{{ $k->nama_kategori }}</a>
            @endforeach
        </div>
        <div class="result-info">
            <i class="dot"></i> {{ $daftar->total() }} produk &middot; {{ $kategoriAktif?->nama_kategori ?? 'Semua kategori' }}
        </div>
    </div>

    @if ($daftar->total() > 0)
        <div class="grid">
            @foreach ($daftar as $p)
                @php
                    $label = $p->model ?: ($p->kategori->nama_kategori ?? 'Produk');
                    $tag = $p->bahan ?: ($p->kategori->nama_kategori ?? null);
                @endphp
                <article class="card">
                    <a href="{{ route('katalog.show', $p->id_produk) }}" class="card-img">
                        @if ($p->foto_url)
                            <img src="{{ $p->foto_url }}" alt="{{ $p->nama_produk }}" loading="lazy">
                        @else
                            <i class="bi bi-image"></i>
                        @endif
                        <span class="label"><i class="bi bi-grid-1x2"></i> {{ $label }}</span>
                    </a>
                    <div class="card-body">
                        @if ($tag)<span class="tag"><i class="dot"></i> {{ $tag }}</span>@endif
                        <h3><a href="{{ route('katalog.show', $p->id_produk) }}">{{ $p->nama_produk }}</a></h3>
                        <div class="price">{{ $rp($p->harga) }} <small>/ unit</small></div>
                        <div class="card-actions">
                            <a href="{{ route('katalog.show', $p->id_produk) }}" class="btn btn-soft btn-sm"><i class="bi bi-eye"></i> Detail</a>
                            <a href="{{ route('kustomisasi.create', $p->id_produk) }}" class="btn btn-navy btn-sm"><i class="bi bi-sliders"></i> Kustomisasi</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($daftar->hasPages())
            <div class="pager">
                @if ($daftar->onFirstPage())
                    <span class="off">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $daftar->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif

                @foreach ($daftar->getUrlRange(1, $daftar->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="{{ $page == $daftar->currentPage() ? 'on' : '' }}">{{ $page }}</a>
                @endforeach

                @if ($daftar->hasMorePages())
                    <a href="{{ $daftar->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="off">Berikutnya &rsaquo;</span>
                @endif
            </div>
        @endif
    @else
        <div class="empty">
            <i class="bi bi-search"></i>
            @if (request('q'))
                <h3>Produk tidak ditemukan</h3>
                <p>Tidak ada produk yang cocok dengan "{{ request('q') }}". Coba kata kunci lain.</p>
            @elseif (request('kategori'))
                <h3>Belum ada produk pada kategori ini</h3>
                <p>Silakan pilih kategori lain.</p>
            @else
                <h3>Belum ada produk</h3>
                <p>Katalog sedang disiapkan.</p>
            @endif
            <a href="{{ route('katalog.index') }}" class="btn btn-primary">Lihat Semua Produk</a>
        </div>
    @endif

    <section class="cta">
        <span class="ic"><i class="bi bi-rulers"></i></span>
        <div>
            <h2>Butuh Dimensi Khusus untuk Ruangan Anda?</h2>
            <p>Tim fabrikasi kami siap mengukur, merancang 3D, dan memasang langsung di lokasi Anda.</p>
        </div>
        <a href="#" class="btn btn-navy"><i class="bi bi-headset"></i> Konsultasi Fabrikasi</a>
    </section>
</div>
@endsection