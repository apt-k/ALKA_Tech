@extends('layouts.app')

@section('title', 'Keranjang')

@section('content')
@php
    $totalUnit = $items->sum('jumlah');
    $subtotal = $items->sum(function ($item) {
        return $item->produk ? ((float) $item->produk->harga * (int) $item->jumlah) : 0;
    });
    $rupiah = fn ($nominal) => 'Rp ' . number_format((float) $nominal, 0, ',', '.');
@endphp

<div class="wrap cart-page">
    <div class="cart-breadcrumb">
        <a href="{{ route('katalog.index') }}">Beranda</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('katalog.index') }}">Katalog</a>
        <span aria-hidden="true">›</span>
        <strong>Keranjang</strong>
    </div>

    <div class="cart-heading">
        <div>
            <h1>Keranjang</h1>
            <p>Periksa kembali produk dan jumlah unit sebelum melanjutkan pemesanan.</p>
        </div>
        <span class="cart-business-pill">
            <i class="bi bi-gear-wide-connected"></i>
            Pabrikasi Presisi ALKA Tech
        </span>
    </div>

    @if ($errors->any())
        <div class="cart-alert cart-alert-error">
            <i class="bi bi-exclamation-circle"></i>
            <div>
                <strong>Periksa kembali data keranjang.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="cart-layout">
        <section class="cart-panel" aria-labelledby="cart-items-heading">
            <div class="cart-panel-heading">
                <h2 id="cart-items-heading">Produk yang dipilih</h2>
                <span class="cart-item-count">{{ $items->count() }} {{ $items->count() === 1 ? 'Item' : 'Item' }}</span>
            </div>

            @if ($items->isNotEmpty())
                <div class="cart-item-list">
                    @foreach ($items as $item)
                        @if ($item->produk)
                            @php $produk = $item->produk;
                                $spesifikasi = collect([$produk->ukuran, $produk->model, $produk->warna])
                                    ->filter(fn ($value) => filled($value))
                                    ->implode(' · ');
                            @endphp

                            <article class="cart-item">
                                <a href="{{ route('produk.detail', ['id_produk' => $produk->id_produk]) }}" class="cart-product-image" aria-label="Lihat {{ $produk->nama_produk }}">
                                    @if ($produk->foto_url)
                                        <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}">
                                    @else
                                        <i class="bi bi-image"></i>
                                    @endif
                                    <span class="cart-image-label">{{ $produk->kategori->nama_kategori ?? 'Produk ALKA' }}</span>
                                </a>

                                <div class="cart-product-info">
                                    <span class="cart-product-category">{{ $produk->kategori->nama_kategori ?? 'Produk ALKA' }}</span>
                                    <h3>
                                       <h3>
                                            <a href="{{ route('produk.detail', ['id_produk' => $produk->id_produk]) }}">{{ $produk->nama_produk }}</a>
                                        </h3>
                                    </h3>
                                    <p>{{ $spesifikasi !== '' ? $spesifikasi : 'Spesifikasi produk dapat dikonfirmasi kepada tim ALKA Tech.' }}</p>
                                </div>

                                <div class="cart-product-price">
                                    <span>Harga satuan</span>
                                    <strong>{{ $rupiah($produk->harga) }}</strong>
                                </div>

                                <form method="POST"
                                      action="{{ route('keranjang.update', $item->id_keranjang) }}"
                                      class="cart-quantity-form"
                                      aria-label="Ubah jumlah {{ $produk->nama_produk }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="button" class="cart-qty-button" data-qty-step="-1" aria-label="Kurangi jumlah">−</button>
                                    <input type="number" name="jumlah" value="{{ $item->jumlah }}" min="1" max="10" readonly aria-label="Jumlah produk">
                                    <button type="button" class="cart-qty-button" data-qty-step="1" aria-label="Tambah jumlah">+</button>
                                </form>

                                <form method="POST"
                                      action="{{ route('keranjang.destroy', $item->id_keranjang) }}"
                                      class="cart-remove-form"
                                      onsubmit="return confirm('Hapus {{ addslashes($produk->nama_produk) }} dari keranjang?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cart-remove-button">
                                        <i class="bi bi-trash3"></i>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </article>
                        @else
                            <article class="cart-item cart-item-invalid">
                                <div class="cart-product-info">
                                    <strong>Produk tidak tersedia</strong>
                                    <p>Item ini tidak lagi ditemukan di katalog.</p>
                                </div>
                                <form method="POST" action="{{ route('keranjang.destroy', $item->id_keranjang) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cart-remove-button"><i class="bi bi-trash3"></i> Hapus</button>
                                </form>
                            </article>
                        @endif
                    @endforeach
                </div>

                <div class="cart-panel-bottom">
                    <a href="{{ route('katalog.index') }}" class="cart-back-link">
                        <i class="bi bi-arrow-left"></i>
                        Lanjut Belanja
                    </a>
                    <span class="cart-protection-note">
                        <i class="bi bi-shield-check"></i>
                        Proteksi pengiriman kaca tebal &amp; tempered terjamin
                    </span>
                </div>
            @else
                <div class="cart-empty-state">
                    <span class="cart-empty-icon"><i class="bi bi-bag"></i></span>
                    <h3>Keranjang masih kosong</h3>
                    <p>Produk yang kamu tambahkan dari katalog akan muncul di halaman ini.</p>
                    <a href="{{ route('katalog.index') }}" class="cart-primary-button cart-empty-button">
                        Jelajahi Katalog <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            @endif
        </section>

        <aside class="cart-side-column">
            <section class="cart-summary" aria-labelledby="cart-summary-heading">
                <div class="cart-summary-heading">
                    <h2 id="cart-summary-heading">Ringkasan Pemesanan</h2>
                    <i class="bi bi-receipt"></i>
                </div>
                <p class="cart-summary-description">Harga satuan dikalikan jumlah produk. Ongkos kirim dihitung pada tahap berikutnya.</p>

                <div class="cart-summary-row">
                    <span>Total Unit Produk</span>
                    <strong>{{ $totalUnit }} {{ $totalUnit === 1 ? 'Unit' : 'Unit' }}</strong>
                </div>
                <div class="cart-summary-row">
                    <span>Estimasi Pemasangan</span>
                    <strong class="cart-included">Sudah Termasuk</strong>
                </div>
                <div class="cart-summary-row">
                    <span>Biaya Pengiriman</span>
                    <em>Dihitung berikutnya</em>
                </div>

                <div class="cart-subtotal">
                    <span>Subtotal (Rp)</span>
                    <strong>{{ $rupiah($subtotal) }}</strong>
                    <small><i class="bi bi-asterisk"></i> Harga belum termasuk ongkir.</small>
                </div>

                <a
                href="{{ route('pengajuan.index') }}"
                class="cart-primary-button cart-checkout-button"
                >
                Lanjut Pemesanan
                <i class="bi bi-arrow-right"></i>
            </a>
                <div class="cart-assurances">
                    <span><i class="bi bi-shield-check"></i> Garansi presisi aluminium 3 tahun</span>
                    <span><i class="bi bi-headset"></i> Konsultasi teknis dimensi gratis via WhatsApp</span>
                </div>
            </section>

            <a href="{{ route('katalog.index') }}" class="cart-workshop-link">
                <span class="cart-workshop-icon"><i class="bi bi-shop"></i></span>
                <span>
                    <strong>Kunjungi Workshop ALKA</strong>
                    <small>Bisa cek sampel kaca &amp; profil langsung</small>
                </span>
                <i class="bi bi-chevron-right"></i>
            </a>
        </aside>
    </div>

    <section class="cart-quality-note">
        <span class="cart-quality-icon"><i class="bi bi-rulers"></i></span>
        <div>
            <strong>Standar Fabrikasi Presisi ALKA Tech</strong>
            <p>Setiap unit dirakit menggunakan profil aluminium tebal kelas arsitektur tahan korosi, seal silikon kedap debu, serta sistem rel geser bantalan baja ultra-senyap. Penyesuaian ukuran ruang dapat dikoordinasikan setelah konfirmasi pemesanan.</p>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.cart-quantity-form').forEach((form) => {
        const input = form.querySelector('input[name="jumlah"]');
        const buttons = form.querySelectorAll('[data-qty-step]');

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const step = Number(button.dataset.qtyStep);
                const current = Number(input.value);
                const next = Math.min(10, Math.max(1, current + step));

                if (next === current) return;

                input.value = next;
                form.submit();
            });
        });
    });
</script>
@endpush
