@extends('layouts.app')

@section('title', 'Tentang Usaha')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tentang-usaha.css') }}">
@endpush

@section('content')

@php
    $namaUsaha = $usaha?->nama_usaha ?: 'ALKA Tech';

    $kategori = ($tambahan['kategori_usaha'] ?? null)
    ?: 'Aluminium & Kaca';

    $deskripsi = $tambahan['deskripsi'] ?? null;
    $tahunBerdiri = $tambahan['tahun_berdiri'] ?? null;
    $kapasitas = $tambahan['kapasitas_fabrikasi'] ?? null;
    $legalitas = $tambahan['legalitas_entitas'] ?? null;
    $jadwal = $tambahan['jadwal_fabrikasi'] ?? null;
@endphp

<div class="wrap tentang-page">

    <!-- Breadcrumb -->
    <div class="tentang-breadcrumb">

        <a href="{{ route('katalog.index') }}">
            Beranda
        </a>

        <i class="bi bi-chevron-right"></i>

        <strong>Tentang Usaha</strong>
    </div>

    @if($pesanError)

        <div class="tentang-notice">
            <i class="bi bi-info-circle"></i>
            {{ $pesanError }}
        </div>

    @endif

    <!-- ========================================
         PROFIL UTAMA PERUSAHAAN
    ========================================= -->

    <section class="tentang-hero">

        <!-- Foto Workshop -->
        <div class="tentang-workshop">

            @if($fotoWorkshop)

                <img src="{{ $fotoWorkshop }}"
                     class="tentang-workshop-img"
                     alt="Workshop {{ $namaUsaha }}">

            @else

                <div class="tentang-workshop-placeholder">

                    <img src="{{ $logoUsaha }}"
                         alt="Logo {{ $namaUsaha }}">

                </div>

            @endif

            <div class="tentang-workshop-overlay"></div>

            <!-- Label pada gambar -->
            <div class="tentang-workshop-badge">

                <img src="{{ $logoUsaha }}"
                     alt="Logo perusahaan">

                <span>
                    {{ $fotoWorkshop ? 'WORKSHOP RESMI' : 'PROFIL USAHA' }}
                </span>

            </div>

            <!-- Informasi di bawah gambar -->
            <div class="tentang-workshop-caption">

                <div class="tentang-workshop-category">
                    <i class="bi bi-tools"></i>

                    {{ $kategori }}
                </div>

                <h2>{{ $namaUsaha }}</h2>

                <p>
                    Bengkel &amp; Galeri Aluminium dan Kaca
                </p>

                @if($tahunBerdiri)

                    <div class="tentang-workshop-year">

                        <i class="bi bi-calendar3"></i>

                        Berdiri sejak {{ $tahunBerdiri }}

                    </div>

                @endif

            </div>

        </div>

        <!-- Informasi Utama Usaha -->
        <div class="tentang-profile">

            <div class="tentang-eyebrow">

                <span></span>

                PROFIL &amp; INFORMASI BISNIS

            </div>

            <h1>
                Tentang {{ $namaUsaha }}
            </h1>

            <p class="tentang-description">

                {{ $deskripsi ?: 'ALKA Tech menyediakan produk mebel aluminium dan kaca dengan pilihan produk standar serta pemesanan kustom sesuai kebutuhan pelanggan.' }}

            </p>

            <div class="tentang-divider"></div>

            <!-- Kontak Usaha -->
            <div class="tentang-info-box"
                 id="kontak-usaha">

                <div class="tentang-info-icon">

                    <i class="bi bi-telephone"></i>

                </div>

                <div class="tentang-info-content">

                    <h3>Kontak Usaha</h3>

                    @if($nomorTelepon || $linkWhatsapp || $emailUsaha)

                        <p>
                            Hubungi layanan resmi kami untuk
                            konsultasi produk dan pemesanan.
                        </p>

                        @if($nomorTelepon)

                            <div class="tentang-contact-detail">

                                <i class="bi bi-telephone"></i>

                                <a href="tel:{{ $nomorTelepon }}">
                                    {{ $usaha->no_telepon }}
                                </a>

                            </div>

                        @endif

                        @if($emailUsaha)

                            <div class="tentang-contact-detail">

                                <i class="bi bi-envelope"></i>

                                <a href="mailto:{{ str_replace('%40', '@', rawurlencode($emailUsaha)) }}">
                                    {{ $emailUsaha }}
                                </a>

                            </div>

                        @endif

                        <div class="tentang-contact-buttons">

                            @if($linkWhatsapp)

                                <a href="{{ $linkWhatsapp . '?text=' . rawurlencode('Halo ALKA Tech, saya ingin mengetahui informasi lebih lanjut mengenai produk dan layanan ALKA Tech. Terima kasih.') }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="tentang-contact-btn">

                                    <i class="bi bi-whatsapp"></i>

                                    Hubungi via WhatsApp

                                </a>

                            @endif

                        </div>

                    @else

                        <p>
                            Informasi kontak usaha belum tersedia.
                        </p>

                    @endif

                </div>

            </div>

            <!-- Lokasi Workshop -->
            <div class="tentang-info-box">

                <div class="tentang-info-icon tentang-icon-blue">

                    <i class="bi bi-geo-alt"></i>

                </div>

                <div class="tentang-info-content">

                    <h3>Lokasi Workshop</h3>

                    @if($usaha?->alamat)

                        <p>{{ $usaha->alamat }}</p>

                    @elseif($linkMaps)

                        <p>
                            Lihat lokasi workshop melalui Google Maps.
                        </p>

                    @else

                        <p>
                            Informasi alamat workshop belum tersedia.
                        </p>

                    @endif

                    @if($linkMaps)

                        <a href="#lokasi-workshop"
                           class="tentang-contact-btn">

                            <i class="bi bi-map"></i>

                            Lihat Lokasi Workshop

                        </a>

                    @endif

                </div>

            </div>

        </div>

    </section>

    <!-- ========================================
         SEJARAH DAN PERJALANAN USAHA
    ========================================= -->

    @if($usaha?->sejarah || $tahunBerdiri || $kapasitas || $legalitas)

        <section class="tentang-section">

            <div class="tentang-section-heading">
                <span>PERJALANAN PERUSAHAAN</span>
                <div></div>
            </div>

            <div class="tentang-history">

                <div class="tentang-history-main">

                    <div class="tentang-section-icon">

                        <i class="bi bi-building"></i>

                    </div>

                    <h2>Sejarah &amp; Perjalanan Usaha</h2>

                    @if($usaha?->sejarah)

                        <p class="tentang-text-long">

                            {{ $usaha->sejarah }}

                        </p>

                    @endif

                </div>

                @if($tahunBerdiri || $kapasitas || $legalitas)

                    <div class="tentang-history-stats">

                        @if($tahunBerdiri)

                            <div class="tentang-stat">

                                <i class="bi bi-calendar-check"></i>

                                <div>

                                    <small>Tahun Berdiri</small>

                                    <strong>
                                        {{ $tahunBerdiri }}
                                    </strong>

                                </div>

                            </div>

                        @endif

                        @if($legalitas)

                            <div class="tentang-stat">

                                <i class="bi bi-buildings"></i>

                                <div>

                                    <small>Entitas Usaha</small>

                                    <strong>
                                        {{ $legalitas }}
                                    </strong>

                                </div>

                            </div>

                        @endif

                        @if($kapasitas)

                            <div class="tentang-stat">

                                <i class="bi bi-gear"></i>

                                <div>

                                    <small>Kapasitas Fabrikasi</small>

                                    <strong>
                                        {{ $kapasitas }}
                                    </strong>

                                </div>

                            </div>

                        @endif

                    </div>

                @endif

            </div>

        </section>

    @endif

    <!-- ========================================
         VISI DAN MISI PERUSAHAAN
    ========================================= -->

    @if($usaha?->visi || count($misi) > 0)

        <section class="tentang-section">

            <div class="tentang-section-heading">

                <span>VISI &amp; MISI PERUSAHAAN</span>

                <div></div>

            </div>

            <div class="tentang-visi-misi">

                <!-- Visi -->
                @if($usaha?->visi)

                    <article class="tentang-value-card">

                        <div class="tentang-section-icon">
                            <i class="bi bi-eye"></i>
                        </div>

                        <h2>Visi Perusahaan</h2>

                        <p class="tentang-text-long">

                            {{ $usaha->visi }}

                        </p>

                    </article>

                @endif

                <!-- Misi -->
                @if(count($misi) > 0)

                    <article class="tentang-value-card">

                        <div class="tentang-section-icon">

                            <i class="bi bi-bullseye"></i>

                        </div>

                        <h2>Misi Perusahaan</h2>

                        <ul class="tentang-misi-list">

                            @foreach($misi as $item)

                                <li>

                                    <i class="bi bi-check-circle-fill"></i>

                                    <span>{{ $item }}</span>

                                </li>

                            @endforeach

                        </ul>

                    </article>

                @endif

            </div>

        </section>

    @endif

    <!-- ========================================
         PANDUAN OPERASIONAL DAN LAYANAN
    ========================================= -->

    <section class="tentang-section">

        <div class="tentang-section-heading">

            <span>PANDUAN OPERASIONAL &amp; LAYANAN</span>

            <div></div>

        </div>

        <div class="tentang-services">

            <!-- Waktu Pengerjaan -->
            <article class="tentang-service-card">

                <div class="tentang-section-icon">

                    <i class="bi bi-clock"></i>

                </div>

                <h3>Waktu Pengerjaan</h3>

                <p>
                    Waktu pengerjaan mengikuti spesifikasi produk,
                    jumlah pesanan, serta kesepakatan dalam
                    penawaran harga.
                </p>

                <div class="tentang-service-bottom">

                    <i class="bi bi-calendar-check"></i>

                    Sesuai kesepakatan pesanan

                </div>

            </article>

            <!-- Cara Memesan -->
            <article class="tentang-service-card">

                <div class="tentang-section-icon">

                    <i class="bi bi-tools"></i>

                </div>

                <h3>Cara Memesan</h3>

                <p>
                    Pilih produk, tentukan spesifikasi standar
                    atau kustomisasi, lengkapi data, kemudian
                    lanjutkan proses pemesanan.
                </p>

                <a href="{{ route('katalog.index') }}"
                   class="tentang-service-bottom">

                    <i class="bi bi-arrow-right-circle"></i>

                    Mulai memilih produk

                </a>

            </article>

            <!-- Jadwal Fabrikasi -->
            <article class="tentang-service-card">

                <div class="tentang-section-icon">

                    <i class="bi bi-calendar-week"></i>

                </div>

                <h3>Jadwal Fabrikasi</h3>

                <p class="tentang-text-long">

                    {{ $jadwal ?: 'Jadwal fabrikasi belum dicantumkan. Hubungi pihak usaha untuk mendapatkan informasi lebih lanjut.' }}

                </p>

                <div class="tentang-service-bottom">

                    <i class="bi bi-geo-alt"></i>

                    Workshop {{ $namaUsaha }}

                </div>

            </article>

        </div>

    </section>

    <!-- ========================================
         PETA LOKASI WORKSHOP
    ========================================= -->

    <section class="tentang-section"
             id="lokasi-workshop">

        <div class="tentang-section-heading">

            <span>LOKASI WORKSHOP</span>

            <div></div>

        </div>

        <div class="tentang-location">

            <div class="tentang-location-detail">

                <div class="tentang-section-icon">

                    <i class="bi bi-geo-alt-fill"></i>

                </div>

                <h2>Lokasi {{ $namaUsaha }}</h2>

                <p class="tentang-location-sub">
                    Bengkel &amp; Galeri Aluminium dan Kaca
                </p>

                <div class="tentang-address">

                    <i class="bi bi-geo-alt"></i>

                    <div>

                        <strong>Alamat Workshop</strong>

                        <p>

                            {{ $usaha?->alamat ?: 'Alamat lengkap belum tersedia.' }}

                        </p>

                    </div>

                </div>

                @if($jadwal)

                    <div class="tentang-address">

                        <i class="bi bi-clock"></i>

                        <div>

                            <strong>Jadwal Fabrikasi</strong>

                            <p class="tentang-text-long">
                                {{ $jadwal }}
                            </p>

                        </div>

                    </div>

                @endif

                @if($linkMaps)

                    <a href="{{ $linkMaps }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="tentang-map-btn">

                        <i class="bi bi-map"></i>

                        Buka di Google Maps

                        <i class="bi bi-box-arrow-up-right"></i>

                    </a>

                @endif

            </div>

            <!-- Google Maps -->
            <div class="tentang-map">

                @if($mapEmbed)

                    <iframe
                        src="{{ $mapEmbed }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Lokasi Workshop {{ $namaUsaha }}"
                        allowfullscreen>
                    </iframe>

                @else

                    <div class="tentang-map-placeholder">

                        <i class="bi bi-map"></i>

                        <p>
                            {{ $linkMaps ? 'Buka Google Maps untuk melihat lokasi workshop.' : 'Peta akan ditampilkan setelah alamat atau koordinat tersedia.' }}
                        </p>

                    </div>

                @endif

            </div>

        </div>

    </section>

    <!-- ========================================
         CTA MENUJU KATALOG PRODUK
    ========================================= -->

    <section class="tentang-cta">

        <div class="tentang-cta-icon">

            <i class="bi bi-box-seam"></i>

        </div>

        <div class="tentang-cta-content">

            <h2>
                Siap mengeksplorasi koleksi furnitur?
            </h2>

            <p>
                Lihat katalog produk standar maupun kustom
                sesuai kebutuhan ruang Anda.
            </p>

        </div>

        <a href="{{ route('katalog.index') }}"
           class="tentang-cta-btn">

            Buka Katalog Produk

            <i class="bi bi-arrow-right"></i>

        </a>

    </section>

</div>

@endsection