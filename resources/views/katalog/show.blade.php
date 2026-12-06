@extends('layouts.app')
@section('title', $produk->nama_produk)

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kode = 'ALK-' . str_pad($produk->id_produk, 4, '0', STR_PAD_LEFT);
    $warna = collect(preg_split('/\s*[,\/;]\s*/', (string) $produk->warna))->filter()->values();
@endphp

<div class="wrap">
    <div class="d-top">
        <div class="crumbs">
            <a href="{{ route('katalog.index') }}"><i class="bi bi-arrow-left"></i> Katalog Produk</a> /
            <a href="{{ route('katalog.index', ['kategori' => $produk->id_kategori]) }}">{{ $produk->kategori->nama_kategori ?? 'Produk' }}</a> /
            <b>Detail Produk</b>
        </div>
        <span class="pill-info"><i class="dot"></i> Unit Standar Siap Produksi (7–10 Hari Kerja)</span>
    </div>

    <div class="detail">
        <div>
            <div class="photo">
                @if ($produk->foto_url)
                    <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}">
                    <a href="{{ $produk->foto_url }}" target="_blank" rel="noopener" class="fs-btn" title="Lihat ukuran penuh">
                        <i class="bi bi-arrows-fullscreen"></i>
                    </a>
                @else
                    <i class="bi bi-image"></i>
                @endif
                <div class="photo-tags">
                    <span class="ptag"><i class="bi bi-patch-check"></i> Katalog Standar · Tersedia Opsi Custom</span>
                    <span class="ptag w">Kode: {{ $kode }}</span>
                </div>
            </div>

            <div class="warranty">
                <span class="ic"><i class="bi bi-shield-check"></i></span>
                <div>
                    <b>Garansi Presisi Sambungan &amp; Roda Geser 1 Tahun</b>
                    <p>Termasuk perawatan roller rel bawah dan kekencangan struktur kaca tempered.</p>
                </div>
                <i class="bi bi-check-circle ok"></i>
            </div>
        </div>

        <div>
            <div class="eyebrow-b">{{ $produk->kategori->nama_kategori ?? 'Produk ALKA' }}</div>
            <h1 class="title">{{ $produk->nama_produk }}</h1>
            @if ($produk->deskripsi)
                <div class="lead">{!! nl2br(e($produk->deskripsi)) !!}</div>
            @endif

            <div class="box price-box">
                <div class="label-s">Harga Unit Standar</div>
                <div class="price-big">{{ $rp($produk->harga) }} <small>/ unit</small></div>
                <div class="stock"><i class="dot g"></i> Tersedia bahan baku standar di workshop</div>
            </div>

            <div class="box spec-box">
                <div class="spec-head"><span>Spesifikasi Unit</span><span>Standar Fabrikasi</span></div>
                @if ($produk->ukuran)<div class="spec-row"><span>Ukuran</span><b>{{ $produk->ukuran }}</b></div>@endif
                @if ($produk->bahan)<div class="spec-row"><span>Bahan</span><b>{{ $produk->bahan }}</b></div>@endif
                @if ($produk->model)<div class="spec-row"><span>Model</span><b>{{ $produk->model }}</b></div>@endif
                @if ($warna->isNotEmpty())
                    <div class="spec-row">
                        <span>Warna</span>
                        <div class="swatches">
                            @foreach ($warna as $w)<span class="sw"><i></i>{{ $w }}</span>@endforeach
                        </div>
                    </div>
                @endif
                @if (! $produk->ukuran && ! $produk->bahan && ! $produk->model && $warna->isEmpty())
                    <div class="spec-row"><span>Spesifikasi</span><b>Belum diisi</b></div>
                @endif
            </div>

            <form method="POST" action="{{ route('keranjang.store') }}">
                @csrf
                <input type="hidden" name="id_produk" value="{{ $produk->id_produk }}">

                <div class="box qty-box">
                    <div>
                        <b>Jumlah</b>
                        <small>Maksimal 10 unit per pesanan kilat</small>
                    </div>
                    <div class="stepper">
                        <button type="button" id="kurang" aria-label="Kurangi">&minus;</button>
                        <input type="number" name="jumlah" id="jumlah" value="1" min="1" max="10">
                        <button type="button" id="tambah" aria-label="Tambah">+</button>
                    </div>
                </div>
                @error('jumlah')<div class="err">{{ $message }}</div>@enderror

                <div class="cta-row">
                    <button type="submit" class="btn btn-soft btn-lg"><i class="bi bi-bag"></i> Masukkan Keranjang</button>
                    <a href="{{ route('kustomisasi.create', $produk->id_produk) }}" class="btn btn-navy btn-lg"><i class="bi bi-sliders"></i> Kustomisasi</a>
                </div>
            </form>

            <div class="note"><i class="bi bi-info-circle"></i> Harga standar. Harga kustom ditentukan melalui penawaran admin.</div>

            <div class="box survey">
                <span class="ic"><i class="bi bi-tools"></i></span>
                <div>
                    <b>Butuh survei dimensi ke lokasi Anda?</b>
                    <p>Tim ALKA Tech melayani pengukuran langsung untuk wilayah Jabodetabek.</p>
                </div>
                <a href="#" class="btn">Jadwalkan</a>
            </div>
        </div>
    </div>
</div>

<section class="why">
    <div class="wrap">
        <div class="why-head">
            <div>
                <div class="eyebrow-b">Kualitas Rekayasa &amp; Presisi</div>
                <h2>Mengapa Memilih Fabrikasi ALKA Tech?</h2>
            </div>
            <p>Standar joinery kelas arsitektural memastikan mebel tahan rayap, tahan kelembapan tinggi, dan awet puluhan tahun.</p>
        </div>
        <div class="why-grid">
            <div class="why-card">
                <span class="ic"><i class="bi bi-droplet"></i></span>
                <h3>100% Anti Lembap &amp; Karat</h3>
                <p>Profil aluminium anodized kualitas premium tidak akan lapuk akibat dinding lembap atau cipratan air, ideal untuk iklim tropis.</p>
                <span class="ref">Uji Korosi ISO 9227 Terpenuhi &rsaquo;</span>
            </div>
            <div class="why-card">
                <span class="ic"><i class="bi bi-door-open"></i></span>
                <h3>Sistem Rel Silent-Glide</h3>
                <p>Roda nilon bantalan ganda dengan rel aluminium recessed menghasilkan geseran pintu hening, kokoh, dan tanpa goyangan.</p>
                <span class="ref">Daya Tahan 50.000 Siklus Buka-Tutup &rsaquo;</span>
            </div>
            <div class="why-card">
                <span class="ic"><i class="bi bi-tools"></i></span>
                <h3>Pilihan Kaca Custom Tempered</h3>
                <p>Tersedia kaca moru/fluted, bronze reflective, frosted sandblast, hingga ribben hitam dengan ketebalan standar aman 5mm-8mm.</p>
                <span class="ref">Sertifikasi Kaca SNI Tempered &rsaquo;</span>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const jumlah = document.getElementById('jumlah');
    const batas = (n) => Math.min(10, Math.max(1, n || 1));
    document.getElementById('kurang').addEventListener('click', () => { jumlah.value = batas((+jumlah.value) - 1); });
    document.getElementById('tambah').addEventListener('click', () => { jumlah.value = batas((+jumlah.value) + 1); });
    jumlah.addEventListener('change', () => { jumlah.value = batas(+jumlah.value); });
</script>
@endpush