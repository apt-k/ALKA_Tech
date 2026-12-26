<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        @yield('title', 'Admin') - ALKA.TECH
    </title>

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <link rel="stylesheet"
          href="{{ asset('css/admin.css') }}">

    @stack('styles')

</head>

<body>

@php

    $menu = [

        [
            'Dashboard',
            'bi-grid',
            'admin.dashboard',
            'admin.dashboard'
        ],

        [
            'Pengelolaan Katalog',
            'bi-box-seam',
            'admin.produk.index',
            ['admin.produk.*', 'admin.kategori.*']
        ],

        [
            'Data Pelanggan',
            'bi-people',
            'admin.pelanggan.index',
            'admin.pelanggan.*'
        ],

        [
            'Pengelolaan Pesanan',
            'bi-clipboard-check',
            'admin.pesanan.index',
            'admin.pesanan.*'
        ],

        [
            'Pengelolaan Transaksi',
            'bi-cash-stack',
            'admin.transaksi.index',
            'admin.transaksi.*'
        ],

        [
            'Laporan Keuangan',
            'bi-graph-up-arrow',
            'admin.laporan.index',
            'admin.laporan.*'
        ],

        [
            'Profil Admin',
            'bi-person-gear',
            'admin.profil.index',
            'admin.profil.*'
        ],

    ];

@endphp

<div class="app">

    <aside class="sidebar" id="sidebar">

        <div class="brand">

            <img src="{{ asset('images/logo.png') }}"
                 alt="ALKA.TECH"
                 onerror="this.style.display='none'">

            <div>

                <strong>ALKA.TECH</strong>

                <small>ALUMINIUM &amp; KACA</small>

            </div>

        </div>

        <div class="nav-label">

            NAVIGASI SISTEM

        </div>

        <nav class="nav">

            @foreach ($menu as [$label, $icon, $route, $pattern])

                <a href="{{ $route ? route($route) : '#' }}"
                   class="{{ $pattern && request()->routeIs(...(array) $pattern) ? 'active' : '' }}">

                    <i class="bi {{ $icon }}"></i>

                    {{ $label }}

                </a>

            @endforeach

        </nav>

        <form class="logout"
              method="POST"
              action="{{ route('admin.logout') }}">

            @csrf

            <button type="submit">

                <i class="bi bi-box-arrow-left"></i>

                Logout

            </button>

        </form>

    </aside>

    <div class="main">

        <header class="topbar">

            <button class="menu-btn"
                    type="button"
                    onclick="document.getElementById('sidebar').classList.toggle('open')">

                <i class="bi bi-list"></i>

            </button>

            <div class="crumb">

                ALKA.TECH Admin

                <span>Enterprise Control</span>

                <i class="dot"></i>

                Sistem Operasional Aktif

            </div>

            <div class="user">

                <div>

                    <strong>

                        {{ auth('admin')->user()->nama_admin }}

                    </strong>

                    <small>Administrator</small>

                </div>

                <span class="avatar">

                    <i class="bi bi-person"></i>

                </span>

            </div>

        </header>

        <main class="content">

            @if (session('success'))

                <div class="alert alert-success">

                    {{ session('success') }}

                </div>

            @endif

            @if (session('error'))

                <div class="alert alert-error">

                    {{ session('error') }}

                </div>

            @endif

            @yield('content')

        </main>

    </div>

</div>

@stack('scripts')

</body>

</html>