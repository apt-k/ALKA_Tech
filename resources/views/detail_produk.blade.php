@extends('layouts.app')
@section('title', isset($product) ? $product->nama_produk : 'Produk tidak tersedia')

@section('content')
@if (isset($product))
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kode = 'ALK-' . str_pad($product->id_produk, 4, '0', STR_PAD_LEFT);
    $warna = collect(preg_split('/\s*[,\/;]\s*/', (string) $product->warna))->filter()->values();
@endphp

<div class="wrap">
    <div class="d-top">
        <div class="crumbs">
            <a href="{{ route('katalog.index') }}">
                <i class="bi bi-arrow-left"></i> Katalog Produk
            </a> /
            <a href="{{ route('katalog.kategori', $product->id_kategori) }}">
                {{ $product->kategori->nama_kategori ?? 'Produk' }}
            </a> /
            <b>Detail Produk</b>
        </div>

        <span class="pill-info">
            <i class="bi bi-clock"></i>
            Waktu Pengerjaan Menyesuaikan Spesifikasi Pesanan
        </span>
    </div>

    <div class="detail">
        <div>
            <div class="photo">
                @if ($product->foto_url)
                    <img src="{{ $product->foto_url }}"
                         alt="{{ $product->nama_produk }}">

                    <a href="{{ $product->foto_url }}"
                       target="_blank"
                       rel="noopener"
                       class="fs-btn"
                       title="Lihat ukuran penuh">
                        <i class="bi bi-arrows-fullscreen"></i>
                    </a>
                @else
                    <i class="bi bi-image"></i>
                @endif

                <div class="photo-tags">
                    <span class="ptag">
                        <i class="bi bi-patch-check"></i>
                        Katalog Standar · Tersedia Opsi Custom
                    </span>

                    <span class="ptag w">
                        Kode: {{ $kode }}
                    </span>
                </div>
            </div>

            {{-- Informasi Perawatan Produk --}}
            <div class="warranty">
                <span class="ic">
                    <i class="bi bi-stars"></i>
                </span>

                <div>
                    <b>Perawatan Produk Aluminium &amp; Kaca</b>

                    <p>
                        Bersihkan permukaan secara berkala menggunakan
                        kain lembut dan hindari bahan pembersih abrasif
                        untuk menjaga tampilan produk.
                    </p>
                </div>

                <i class="bi bi-info-circle ok"></i>
            </div>
        </div>

        <div>
            <div class="eyebrow-b">
                {{ $product->kategori->nama_kategori ?? 'Produk ALKA' }}
            </div>

            <h1 class="title">
                {{ $product->nama_produk }}
            </h1>

            @if ($product->deskripsi)
                <div class="lead">
                    {!! nl2br(e($product->deskripsi)) !!}
                </div>
            @endif

            {{-- Harga Produk --}}
            <div class="box price-box">
                <div class="label-s">Harga Unit Standar</div>

                <div class="price-big">
                    {{ $rp($product->harga) }}
                    <small>/ unit</small>
                </div>

                <div class="stock">
                    <i class="bi bi-info-circle"></i>
                    Harga berlaku untuk spesifikasi produk standar
                </div>
            </div>

            {{-- Spesifikasi Produk --}}
            <div class="box spec-box">
                <div class="spec-head">
                    <span>Spesifikasi Unit</span>
                    <span>Standar Fabrikasi</span>
                </div>

                @if ($product->ukuran)
                    <div class="spec-row">
                        <span>Ukuran</span>
                        <b>{{ $product->ukuran }}</b>
                    </div>
                @endif

                @if ($product->bahan)
                    <div class="spec-row">
                        <span>Bahan</span>
                        <b>{{ $product->bahan }}</b>
                    </div>
                @endif

                @if ($product->model)
                    <div class="spec-row">
                        <span>Model</span>
                        <b>{{ $product->model }}</b>
                    </div>
                @endif

                @if ($warna->isNotEmpty())
                    <div class="spec-row">
                        <span>Warna</span>

                        <div class="swatches">
                            @foreach ($warna as $w)
                                <span class="sw">
                                    <i></i>
                                    {{ $w }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! $product->ukuran && ! $product->bahan && ! $product->model && $warna->isEmpty())
                    <div class="spec-row">
                        <span>Spesifikasi</span>
                        <b>Belum diisi</b>
                    </div>
                @endif
            </div>

            {{-- Form Keranjang --}}
            <form method="POST" action="{{ route('keranjang.store') }}">
                @csrf

                <input type="hidden"
                       name="id_produk"
                       value="{{ $product->id_produk }}">

                <div class="box qty-box">
                    <div>
                        <b>Jumlah</b>
                        <small>Maksimal 10 unit per pesanan kilat</small>
                    </div>

                    <div class="stepper">
                        <button type="button"
                                id="kurang"
                                aria-label="Kurangi">
                            &minus;
                        </button>

                        <input type="number"
                               name="jumlah"
                               id="jumlah"
                               value="1"
                               min="1"
                               max="10">

                        <button type="button"
                                id="tambah"
                                aria-label="Tambah">
                            +
                        </button>
                    </div>
                </div>

                @error('jumlah')
                    <div class="err">{{ $message }}</div>
                @enderror

                <div class="cta-row">
                    <button type="submit"
                            class="btn btn-soft btn-lg">
                        <i class="bi bi-bag"></i>
                        Masukkan Keranjang
                    </button>

                    <a href="{{ route('kustomisasi.create', $product->id_produk) }}"
                       class="btn btn-navy btn-lg">
                        <i class="bi bi-sliders"></i>
                        Kustomisasi
                    </a>
                </div>
            </form>

            <div class="note">
                <i class="bi bi-info-circle"></i>
                Harga standar. Harga kustom ditentukan melalui penawaran admin.
            </div>

            {{-- Konsultasi Ukuran dan Kustomisasi --}}
            <div class="box survey">
                <span class="ic">
                    <i class="bi bi-chat-dots"></i>
                </span>

                <div>
                    <b>Butuh Konsultasi Ukuran &amp; Kustomisasi?</b>

                    <p>
                        Hubungi ALKA Tech untuk mendiskusikan ukuran,
                        desain, material, dan spesifikasi produk
                        sesuai kebutuhan Anda.
                    </p>
                </div>

                <a href="{{ route('tentang-usaha.index') }}#kontak-usaha"
                   class="btn">
                    Hubungi Kami
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Keunggulan Produk dan Layanan --}}
<section class="why">
    <div class="wrap">

        <div class="why-head">
            <div>
                <div class="eyebrow-b">
                    Keunggulan Produk &amp; Layanan
                </div>

                <h2>Mengapa Memilih ALKA Tech?</h2>
            </div>

            <p>
                Menghadirkan produk furnitur aluminium dan kaca
                yang fungsional, modern, serta dapat disesuaikan
                dengan kebutuhan pelanggan.
            </p>
        </div>

        <div class="why-grid">

            {{-- Keunggulan Material --}}
            <div class="why-card">
                <span class="ic">
                    <i class="bi bi-shield-check"></i>
                </span>

                <h3>Material Aluminium &amp; Kaca</h3>

                <p>
                    Menggunakan material aluminium dan kaca
                    yang mudah dirawat, tahan terhadap kelembapan,
                    serta memberikan tampilan modern pada ruangan.
                </p>

                <span class="ref">
                    Material mudah dirawat
                </span>
            </div>

            {{-- Keunggulan Kustomisasi --}}
            <div class="why-card">
                <span class="ic">
                    <i class="bi bi-rulers"></i>
                </span>

                <h3>Desain Standar &amp; Kustom</h3>

                <p>
                    Tersedia pilihan produk standar serta
                    pemesanan kustom dengan ukuran, desain,
                    dan spesifikasi sesuai kebutuhan ruangan.
                </p>

                <span class="ref">
                    Kustomisasi fleksibel
                </span>
            </div>

            {{-- Keunggulan Pemesanan --}}
            <div class="why-card">
                <span class="ic">
                    <i class="bi bi-clipboard-check"></i>
                </span>

                <h3>Pemesanan Transparan</h3>

                <p>
                    Pelanggan dapat mengajukan pesanan, meninjau
                    penawaran harga produk kustom, melakukan
                    pembayaran, serta memantau status pesanan.
                </p>

                <span class="ref">
                    Informasi pesanan terintegrasi
                </span>
            </div>

        </div>
    </div>
</section>

@push('scripts')
<script>
    const jumlah = document.getElementById('jumlah');
    const batas = (n) => Math.min(10, Math.max(1, n || 1));

    document.getElementById('kurang').addEventListener('click', () => {
        jumlah.value = batas((+jumlah.value) - 1);
    });

    document.getElementById('tambah').addEventListener('click', () => {
        jumlah.value = batas((+jumlah.value) + 1);
    });

    jumlah.addEventListener('change', () => {
        jumlah.value = batas(+jumlah.value);
    });
</script>
@endpush

@else
    <div class="wrap">
        <div class="empty">
            <i class="bi bi-box-seam"></i>

            <h3>{{ ucfirst($pesan_error) }}</h3>

            <p>
                Produk yang Anda cari tidak ada atau
                sudah dihapus dari katalog.
            </p>

            <a href="{{ route('katalog.index') }}"
               class="btn btn-primary">
                Kembali ke Katalog
            </a>
        </div>
    </div>
@endif
@endsection