@extends('layouts.app')

@section('title', 'Profil Pengguna')

@push('styles')
    <link
        rel="stylesheet"
        href="{{ asset('css/profil-pengguna.css') }}"
    >
@endpush

@section('content')

@php

    $modeEdit = request()->boolean('edit') || $errors->any();

    $rupiah = fn ($nominal) => 'Rp ' . number_format(
        $nominal,
        0,
        ',',
        '.'
    );

@endphp

<div class="profil-pengguna">
    <div class="wrap">

        {{-- HEADER HALAMAN --}}
        <div class="profil-header">

            <div>

                <div class="profil-breadcrumb">

                    <a href="{{ route('katalog.index') }}">
                        Beranda
                    </a>

                    <i class="bi bi-chevron-right"></i>

                    <strong>Profil Pengguna</strong>

                </div>

                <h1>Profil Pengguna</h1>

            </div>

            @if ($customer->google_id)

                <div class="profil-google-status">

                    <span class="profil-status-dot"></span>

                    Akun Terhubung Google

                </div>

            @endif

        </div>


        {{-- LAYOUT UTAMA --}}
        <div class="profil-layout">

            {{-- KOLOM KIRI --}}
            <div class="profil-left">

                {{-- CARD PROFIL --}}
                <section class="profil-card">

                    <div class="profil-card-heading">

                        <div>
                            <h2>Profil Anda</h2>
                        </div>

                        <span class="profil-badge">

                            <i class="bi bi-shield-check"></i>

                            Pelanggan Terdaftar

                        </span>

                    </div>

                    <p class="profil-description">

                        Kelola informasi akun dan data pengiriman
                        untuk kebutuhan pemesanan ALKA Tech.

                    </p>


                    {{-- INFORMASI MODE PROFIL --}}
                    <div class="profil-mode {{ $modeEdit ? 'editing' : '' }}">

                        <span>

                            <i class="bi {{ $modeEdit
                                ? 'bi-pencil-square'
                                : 'bi-info-circle' }}"></i>

                            @if ($modeEdit)

                                Mode edit · Perbarui data profil Anda,
                                kemudian simpan perubahan.

                            @else

                                Mode lihat · Pilih
                                <strong>Edit profil</strong>
                                untuk mengubah rincian kontak.

                            @endif

                        </span>

                        @if ($customer->google_id)

                            <small>OAuth 2.0</small>

                        @endif

                    </div>


                    {{-- PESAN VALIDASI --}}
                    @if ($errors->any())

                        <div class="profil-validation-alert">

                            <i class="bi bi-exclamation-circle"></i>

                            <div>

                                <strong>Data tidak valid.</strong>

                                <p>

                                    Silakan periksa kembali informasi
                                    profil yang Anda masukkan.

                                </p>

                            </div>

                        </div>

                    @endif


                    {{-- FORM PROFIL --}}
                    <form
                        action="{{ route('profil.update') }}"
                        method="POST"
                        novalidate
                    >

                        @csrf
                        @method('PATCH')


                        {{-- EMAIL GOOGLE --}}
                        <div class="profil-form-group">

                            <div class="profil-label-row">

                                <label for="emailGoogle">

                                    Email Google

                                </label>

                                <small>
                                    Tidak dapat diubah
                                </small>

                            </div>

                            <div class="profil-input-wrap profil-email">

                                <i class="bi bi-google profil-google-icon"></i>

                                <input
                                    type="email"
                                    id="emailGoogle"
                                    value="{{ $customer->email }}"
                                    readonly
                                >

                                <i class="bi bi-lock profil-lock-icon"></i>

                            </div>

                            <small class="profil-help">

                                <i class="bi bi-link-45deg"></i>

                                Email terhubung dengan akun Google
                                dan tidak dapat diubah melalui halaman ini.

                            </small>

                        </div>


                        {{-- NAMA LENGKAP --}}
                        <div class="profil-form-group">

                            <div class="profil-label-row">

                                <label for="namaCustomer">

                                    Nama Lengkap

                                </label>

                            </div>

                            <div class="profil-input-wrap">

                                <i class="bi bi-person"></i>

                                <input
                                    type="text"
                                    id="namaCustomer"
                                    name="nama_customer"
                                    value="{{ $modeEdit
                                        ? old('nama_customer', $customer->nama_customer)
                                        : $customer->nama_customer }}"
                                    placeholder="Masukkan nama lengkap"
                                    maxlength="100"
                                    required
                                    @readonly(!$modeEdit)
                                >

                            </div>

                            @error('nama_customer')

                                <small class="profil-error">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>


                        {{-- NOMOR TELEPON --}}
                        <div class="profil-form-group">

                            <div class="profil-label-row">

                                <label for="nomorTelepon">

                                    Nomor Telepon / WhatsApp

                                </label>

                                <small class="profil-label-info">

                                    Kontak pemesanan

                                </small>

                            </div>

                            <div class="profil-input-wrap">

                                <i class="bi bi-telephone"></i>

                                <input
                                    type="tel"
                                    id="nomorTelepon"
                                    name="no_hp"
                                    value="{{ $modeEdit
                                        ? old('no_hp', $customer->no_hp)
                                        : $customer->no_hp }}"
                                    placeholder="Contoh: 081234567890"
                                    maxlength="16"
                                    @readonly(!$modeEdit)
                                >

                            </div>

                            @error('no_hp')

                                <small class="profil-error">

                                    {{ $message }}

                                </small>

                            @enderror

                            @if (!$customer->no_hp && !$modeEdit)

                                <small class="profil-help">

                                    Nomor telepon belum dilengkapi.

                                </small>

                            @endif

                        </div>


                        {{-- INFORMASI ALAMAT PENGIRIMAN --}}
                        <div class="profil-address-heading">

                            <h3>

                                <i class="bi bi-geo-alt"></i>

                                Alamat Pengiriman & Pemasangan

                            </h3>

                            <p>

                                Lengkapi informasi wilayah dan alamat
                                untuk mempermudah pengajuan pemesanan.

                            </p>

                        </div>


                        {{-- FORM ALAMAT YANG SAMA DENGAN PEMESANAN --}}
                        @include('components.ongkir', [
                            'jenis' => 'profil',
                            'modeEdit' => $modeEdit
                        ])


                        {{-- TOMBOL EDIT DAN SIMPAN --}}
                        <div class="profil-actions">

                            @if ($modeEdit)

                                <a
                                    href="{{ route('profil.index') }}"
                                    class="profil-btn profil-btn-edit"
                                >

                                    <i class="bi bi-x-lg"></i>

                                    Batal

                                </a>

                            @else

                                <a
                                    href="{{ route('profil.index', ['edit' => 1]) }}"
                                    class="profil-btn profil-btn-edit"
                                >

                                    <i class="bi bi-pencil"></i>

                                    Edit profil

                                </a>

                            @endif

                            <button
                                type="submit"
                                class="profil-btn profil-btn-save"
                                @disabled(!$modeEdit)
                            >

                                <i class="bi bi-check-lg"></i>

                                Simpan profil

                            </button>

                        </div>

                    </form>

                </section>


                {{-- INFORMASI PENGGUNAAN DATA --}}
                <section class="profil-information">

                    <div class="profil-information-icon">

                        <i class="bi bi-truck"></i>

                    </div>

                    <div>

                        <h3>Informasi Pengiriman ALKA Tech</h3>

                        <p>

                            Data nama, nomor telepon, dan alamat pada
                            profil digunakan sebagai data awal saat
                            melakukan pengajuan pemesanan baru.
                            Pastikan informasi tersebut sudah sesuai.

                        </p>

                    </div>

                </section>

            </div>


            {{-- KOLOM KANAN --}}
            <aside class="profil-right">

                {{-- RIWAYAT PEMESANAN --}}
                <section class="profil-card profil-order-card">

                    <div class="profil-card-heading">

                        <h2>Riwayat Pemesanan</h2>

                        <span class="profil-badge profil-active-count">

                            {{ $jumlahPesananAktif }} Aktif

                        </span>

                    </div>

                    <p class="profil-description">

                        Pantau pesanan terakhir dan perkembangan
                        pengerjaan produk Anda.

                    </p>


                    {{-- DAFTAR PESANAN --}}
                    <div class="profil-order-list">

                        @forelse ($riwayatPesanan as $pesanan)

                            @php

                                $isKustom =
                                    $pesanan->jenis_pesanan === 'Kustom';

                                $detail =
                                    $pesanan->detailPesanan->first();

                                $produk = $isKustom
                                    ? $pesanan->kustomisasi?->produk
                                    : $detail?->produk;

                                $namaProduk = $produk?->nama_produk
                                    ?? ($isKustom
                                        ? 'Produk Kustom'
                                        : 'Produk Standar');

                                $jumlahUnit = $isKustom
                                    ? 1
                                    : (int) $pesanan
                                        ->detailPesanan
                                        ->sum('jumlah');

                                $jumlahProdukLain = $isKustom
                                    ? 0
                                    : max(
                                        0,
                                        $pesanan->detailPesanan->count() - 1
                                    );

                                [$teksStatus, $kelasStatus, $ikonStatus]
                                    = $pesanan->badgeStatus();

                                $total =
                                    (float) $pesanan->total_harga
                                    + (float) $pesanan->ongkir;

                                $detailUrl = $isKustom
                                    ? route(
                                        'riwayat.detail',
                                        $pesanan->id_pesanan
                                    )
                                    : route(
                                        'riwayat.detail.standar',
                                        $pesanan->id_pesanan
                                    );

                            @endphp

                            <a
                                href="{{ $detailUrl }}"
                                class="profil-order-item"
                            >

                                <div class="profil-order-top">

                                    <strong class="profil-order-name">

                                        {{ $pesanan->nomorPesanan() }}

                                        · {{ $namaProduk }}

                                        @if ($jumlahProdukLain > 0)

                                            (+{{ $jumlahProdukLain }} produk)

                                        @endif

                                    </strong>

                                    <span class="profil-order-status {{ $kelasStatus }}">

                                        {{ $pesanan->status_pesanan }}

                                    </span>

                                </div>


                                <div class="profil-order-detail">

                                    <i class="bi bi-calendar3"></i>

                                    {{ $pesanan->tanggal_pesanan
                                        ?->copy()
                                        ->locale('id')
                                        ->translatedFormat('d M Y') }}

                                    <span>·</span>

                                    {{ $jumlahUnit }} unit

                                    {{ $isKustom ? 'kustom' : 'standar' }}

                                </div>


                                <div class="profil-order-total">

                                    @if ($pesanan->total_harga === null)

                                        <span>Estimasi Harga:</span>

                                        <strong class="profil-waiting-price">

                                            Menunggu Penawaran

                                        </strong>

                                    @else

                                        <span>Total Tagihan:</span>

                                        <strong>

                                            {{ $rupiah($total) }}

                                        </strong>

                                    @endif

                                </div>

                            </a>

                        @empty

                            {{-- KONDISI BELUM ADA RIWAYAT --}}
                            <div class="profil-empty-order">

                                <div class="profil-empty-icon">

                                    <i class="bi bi-receipt"></i>

                                </div>

                                <strong>

                                    Belum ada riwayat pesanan

                                </strong>

                                <p>

                                    Pesanan yang Anda ajukan
                                    akan ditampilkan di sini.

                                </p>

                            </div>

                        @endforelse

                    </div>


                    {{-- TOMBOL RIWAYAT DAN LOGOUT --}}
                    <div class="profil-order-actions">

                        <a
                            href="{{ route('riwayat.index') }}"
                            class="profil-btn profil-btn-all"
                        >

                            <i class="bi bi-receipt-cutoff"></i>

                            Semua pesanan

                        </a>

                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                        >

                            @csrf

                            <button
                                type="submit"
                                class="profil-btn profil-btn-logout"
                            >

                                <i class="bi bi-box-arrow-right"></i>

                                Keluar akun

                            </button>

                        </form>

                    </div>

                </section>


                {{-- INFORMASI KEAMANAN AKUN --}}
                <section class="profil-card profil-security">

                    <h3>

                        <i class="bi bi-shield-check"></i>

                        Keamanan Data Akun

                    </h3>

                    <p>

                        Informasi nama, nomor telepon, dan alamat
                        digunakan untuk kebutuhan pemesanan,
                        komunikasi, serta pengiriman produk ALKA Tech.

                    </p>

                    @if ($customer->google_id)

                        <div class="profil-security-footer">

                            <span>

                                <i class="bi bi-google"></i>

                                Login Google

                            </span>

                            <span>OAuth 2.0</span>

                        </div>

                    @endif

                </section>

            </aside>

        </div>

    </div>
</div>

@endsection