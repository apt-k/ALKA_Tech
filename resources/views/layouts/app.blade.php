<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ALKA Tech') - ALKA Tech</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/keranjang.css') }}">
    <link rel="stylesheet" href="{{ asset('css/kustomisasi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pengajuan-pemesanan.css') }}">
    @stack('styles')
</head>
<body>
@php
    $pelanggan = auth('customer')->user();
    $jumlahKeranjang = $pelanggan ? $pelanggan->keranjang()->count() : 0;
    $inisial = $pelanggan ? strtoupper(mb_substr($pelanggan->nama_customer, 0, 1)) : null;
@endphp

<header class="site-header">
    <div class="wrap header-in">
        <a href="{{ route('katalog.index') }}" class="brand">
            <strong>ALKA Tech</strong>
            <small>ALUMINIUM &amp; KACA</small>
        </a>

        <nav class="nav" id="nav">
            <a href="{{ route('katalog.index') }}" class="{{ request()->routeIs('katalog.*', 'kustomisasi.*') ? 'on' : '' }}">Katalog Produk</a>
            <a href="{{ route('tentang-usaha.index') }}"
                class="{{ request()->routeIs('tentang-usaha.*') ? 'on' : '' }}">
                    Tentang Usaha
            </a>
            <a href="{{ route('riwayat.index') }}"
                class="{{ request()->routeIs('riwayat.*') ? 'on' : '' }}">
                Riwayat Pesanan
            </a>
        </nav>

        <div class="actions">
            <a href="{{ route('keranjang.index') }}" class="cart-pill">
                <i class="bi bi-bag"></i> Keranjang
                @if ($jumlahKeranjang > 0)<span class="count">{{ $jumlahKeranjang }}</span>@endif
            </a>

            @if ($pelanggan)

            <a
                href="{{ route('profil.index') }}"
                class="avatar profil-avatar {{ request()->routeIs('profil.*') ? 'active' : '' }}"
                title="Profil {{ $pelanggan->nama_customer }}"
                aria-label="Profil Pengguna">
                <i class="bi bi-person"></i>
            </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="btn btn-navy btn-sm">
                    Masuk
                </a>

                <a
                    href="{{ route('login') }}"
                    class="avatar"
                    aria-label="Masuk">
                    <i class="bi bi-person"></i>
                </a>
            @endif

            <button class="menu-btn" type="button" aria-label="Menu" onclick="document.getElementById('nav').classList.toggle('open')">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </div>
</header>

<main>
    @if (session('success') || session('error'))
        <div class="wrap">
            @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="wrap foot">
        <div><b>ALKA Tech</b> &middot; Spesialis Mebel Aluminium &amp; Kaca Berkualitas</div>
        <div class="foot-r">
            <a href="{{ route('tentang-usaha.index') }}#kontak-usaha">
                <i class="bi bi-shop"></i>
                Kontak &amp; lokasi usaha
            </a>
            <span>&copy; {{ date('Y') }} ALKA Tech</span>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>