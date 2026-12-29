@extends('layouts.app')
@section('title', 'Katalog Produk')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $keyword = $keyword ?? request('keyword');
    $kategoriAktif = $categories->firstWhere('id_kategori', request()->route('id_kategori'));
@endphp

<div class="wrap">
    <section class="hero">
        <div>
            <h1>Katalog Produk</h1>
            <p>Mebel aluminium &amp; kaca berkualitas tinggi dengan ukuran standar dan opsi kustomisasi presisi untuk interior kontemporer.</p>
        </div>
        <div class="hero-pill">
            <span><i class="bi bi-patch-check"></i> Grade A Aluminium</span>
            <i class="sep"></i>
            <span><i class="bi bi-sliders"></i> Bisa Kustom Ukuran</span>
        </div>
    </section>

    {{-- formCariProduk(keyword): mengirim kata kunci ke route /katalog/cari --}}
    <form method="GET" action="{{ route('katalog.cari') }}" class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari produk yang kamu minati">
        <button type="submit" class="btn btn-navy">Cari</button>
    </form>

    <div class="filter-row">
        <div class="chips">
            <a href="{{ route('katalog.index') }}" class="chip {{ request()->routeIs('katalog.index') ? 'on' : '' }}">Semua</a>
            @foreach ($categories as $kategori)
                <a href="{{ route('katalog.kategori', $kategori->id_kategori) }}"
                   class="chip {{ $kategoriAktif && $kategoriAktif->id_kategori === $kategori->id_kategori ? 'on' : '' }}">
                                {{ $kategori->nama_kategori }}</a>
            @endforeach
        </div>
        <div class="result-info">
            <i class="dot"></i>
            {{ isset($products) ? $products->total() : 0 }} produk &middot; {{ $kategoriAktif?->nama_kategori ?? 'Semua kategori' }}
            @if ($keyword) &middot; kata kunci "{{ $keyword }}" @endif
        </div>
    </div>

    @if (isset($products))
        <div class="grid">
            @foreach ($products as $produk)
                @php
                    $label = $produk->model ?: ($produk->kategori->nama_kategori ?? 'Produk');
                    $tag = $produk->bahan ?: ($produk->kategori->nama_kategori ?? null);
                @endphp
                <article class="card">
                    {{-- pilihProduk(id_produk): membuka route /produk/{id_produk} --}}
                    <a href="{{ route('produk.detail', $produk->id_produk) }}" class="card-img">
                        @if ($produk->foto_url)
                            <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}" loading="lazy">
                        @else
                            <i class="bi bi-image"></i>
                        @endif
                        <span class="label"><i class="bi bi-grid-1x2"></i> {{ $label }}</span>
                    </a>
                    <div class="card-body">
                        @if ($tag)<span class="tag"><i class="dot"></i> {{ $tag }}</span>@endif
                        <h3><a href="{{ route('produk.detail', $produk->id_produk) }}">{{ $produk->nama_produk }}</a></h3>
                        <div class="price">{{ $rp($produk->harga) }} <small>/ unit</small></div>
                        <div class="card-actions">
                            <a href="{{ route('produk.detail', $produk->id_produk) }}" class="btn btn-soft btn-sm">
                                <i class="bi bi-eye"></i> Detail</a>
                            <a href="{{ route('kustomisasi.create', $produk->id_produk) }}" class="btn btn-navy btn-sm">
                                <i class="bi bi-sliders"></i> Kustomisasi</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($products->hasPages())
            <div class="pager">
                @if ($products->onFirstPage())
                    <span class="off">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $products->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif

                @foreach ($products->getUrlRange(1, $products->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="{{ $page == $products->currentPage() ? 'on' : '' }}">{{ $page }}</a>
                @endforeach

                @if ($products->hasMorePages())
                    <a href="{{ $products->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="off">Berikutnya &rsaquo;</span>
                @endif
            </div>
        @endif
    @else
        {{-- tampilPesanError(pesan_error): menampilkan pesan kesalahan --}}
        <div class="empty">
            <i class="bi bi-search"></i>
            <h3>{{ ucfirst($pesan_error) }}</h3>
            <p>Silakan coba kata kunci atau kategori lain.</p>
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
