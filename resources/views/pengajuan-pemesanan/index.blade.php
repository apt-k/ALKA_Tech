@extends('layouts.app')

@section('title', 'Pengajuan Pemesanan')

@section('content')

@php
    $rupiah = fn ($nominal) =>
        'Rp ' . number_format((float) $nominal, 0, ',', '.');
@endphp

<div class="wrap checkout-page">

    {{-- BREADCRUMB --}}
    <div class="checkout-breadcrumb">

        <a href="{{ route('katalog.index') }}">Beranda</a>
        <span>›</span>

        <a href="{{ route('keranjang.index') }}">
            Keranjang Belanja
        </a>

        <span>›</span>

        <strong>Pengajuan Pemesanan</strong>

    </div>


    {{-- PROGRESS --}}
    <div class="checkout-progress">

        <div class="progress-step completed">
            <span>1</span>
            Pilihan Produk
        </div>

        <div class="progress-line active"></div>

        <div class="progress-step active">
            <span>2</span>
            Informasi & Pengiriman
        </div>

        <div class="progress-line"></div>

        <div class="progress-step">
            <span>3</span>
            Pembayaran Midtrans
        </div>

    </div>


    {{-- JUDUL --}}
    <div class="checkout-heading">

        <div class="checkout-heading-pill">
            <i class="bi bi-patch-check"></i>
            Pesanan Resmi Architectural Grade Fabrication
        </div>

        <h1>Pengajuan Pemesanan</h1>

        <p>
            Lengkapi informasi pelanggan dan pengiriman untuk
            melanjutkan proses pembayaran melalui Midtrans.
        </p>

    </div>


    @if ($errors->any())

        <div class="checkout-error">

            <i class="bi bi-exclamation-circle"></i>

            <div>
                <strong>Periksa kembali data yang kamu masukkan.</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>

        </div>

    @endif


    {{-- FORM PENGAJUAN --}}
    <form
        action="{{ route('pengajuan.store') }}"
        method="POST"
        id="checkoutForm">

        @csrf

        <div class="checkout-layout">

            {{-- KOLOM KIRI --}}
            <div class="checkout-left">

                <section class="checkout-form-card">

                    <div class="checkout-card-heading">

                        <div>

                            <h2>
                                <i class="bi bi-truck"></i>
                                Data pelanggan dan pengiriman
                            </h2>

                            <p>
                                Lengkapi sebelum melanjutkan.
                            </p>

                        </div>

                        <span>Wajib Diisi</span>

                    </div>


                    {{-- NAMA --}}
                    <div class="checkout-field">

                        <div class="checkout-label-row">

                            <label for="namaPenerima">
                                Nama Pelanggan
                            </label>

                            <small>Sesuai KTP / PIC Penerima</small>

                        </div>

                        <div class="checkout-input-wrap">

                            <i class="bi bi-person"></i>

                            <input
                                type="text"
                                name="nama_penerima"
                                id="namaPenerima"
                                value="{{ old('nama_penerima', $customer->nama_customer) }}"
                                placeholder="Nama lengkap pelanggan"
                                maxlength="100"
                                required
                            >

                        </div>

                        @error('nama_penerima')
                            <small class="checkout-error-text">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>


                    {{-- NOMOR TELEPON --}}
                    <div class="checkout-field">

                        <div class="checkout-label-row">

                            <label for="noHp">
                                Nomor Telepon / WhatsApp
                            </label>

                            <small>Konfirmasi survei & kurir</small>

                        </div>

                        <div class="checkout-input-wrap">

                            <i class="bi bi-telephone"></i>

                            <input
                                type="tel"
                                name="no_hp"
                                id="noHp"
                                value="{{ old('no_hp', $customer->no_hp) }}"
                                placeholder="0812 0000 0000"
                                maxlength="20"
                                required
                            >

                        </div>

                        @error('no_hp')
                            <small class="checkout-error-text">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>


                    {{-- ALAMAT DAN PENCARIAN LOKASI --}}
                    @include('components.ongkir', [
                        'jenis' => 'standar'
                    ])


                    {{-- ONGKIR --}}
                    <div class="checkout-shipping">

                        <div class="checkout-shipping-main">

                            <i class="bi bi-geo-alt"></i>

                            <div>

                                <h3>
                                    Ongkos kirim:

                                    <span data-ongkir-nominal>
                                        Belum dihitung
                                    </span>
                                </h3>

                                <p data-ongkir-jarak>
                                    Jarak belum dihitung
                                </p>

                                <p>
                                    Rp30.000 untuk 5 km pertama.
                                    Tambahan Rp5.000 setiap 2 km berikutnya.
                                </p>

                            </div>

                        </div>

                        <span>
                            <i class="bi bi-shield-check"></i>
                            Asuransi Kaca Termasuk
                        </span>

                    </div>


                    {{-- INFORMASI PENGIRIMAN --}}
                    <div class="checkout-info">

                        <i class="bi bi-info-circle"></i>

                        <p>
                            Unit aluminium dan kaca temper dirakit dalam
                            modul presisi terlindung wooden crate.
                            Harap pastikan akses lift barang atau tangga
                            gedung mencukupi lebar minimum 1,2 m
                            saat pengantaran.
                        </p>

                    </div>

                </section>


                {{-- KEUNGGULAN --}}
                <div class="checkout-benefits">

                    <div>
                        <i class="bi bi-tools"></i>

                        <span>
                            <strong>Instalasi Ahli</strong>
                            <small>Teknisi ALKA bersertifikasi</small>
                        </span>
                    </div>

                    <div>
                        <i class="bi bi-shield"></i>

                        <span>
                            <strong>Garansi Anodized</strong>
                            <small>5 tahun anti korosi</small>
                        </span>
                    </div>

                    <div>
                        <i class="bi bi-lock"></i>

                        <span>
                            <strong>Payment Security</strong>
                            <small>Midtrans 256-bit SSL</small>
                        </span>
                    </div>

                </div>

            </div>


            {{-- KOLOM KANAN --}}
            <aside class="checkout-right">

                <section class="checkout-summary-card">

                    <div class="summary-eyebrow">
                        RINGKASAN PEMBELIAN
                    </div>

                    <div class="summary-heading">

                        <h2>Ringkasan pesanan</h2>

                        <span>
                            <i class="bi bi-collection"></i>
                            {{ $items->count() }} Item
                        </span>

                    </div>


                    {{-- DAFTAR PRODUK --}}
                    <div class="summary-products">

                        @foreach ($items as $index => $item)

                            @php
                                $produk = $item->produk;
                                $hargaTotal = round((float) $produk->harga)
                                    * (int) $item->jumlah;
                            @endphp

                            <article class="summary-product">

                                <div class="summary-product-image">

                                    @if ($produk->foto_url)

                                        <img
                                            src="{{ $produk->foto_url }}"
                                            alt="{{ $produk->nama_produk }}"
                                        >

                                    @else

                                        <i class="bi bi-image"></i>

                                    @endif

                                    <span>
                                        Unit {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                                    </span>

                                </div>


                                <div class="summary-product-info">

                                    <div class="summary-product-top">

                                        <h3>
                                            {{ $produk->nama_produk }}
                                        </h3>

                                        <span>
                                            Qty: {{ $item->jumlah }}
                                        </span>

                                    </div>

                                    <p>
                                        {{ $produk->bahan ?? 'Aluminium Frame' }}
                                        ·
                                        {{ $produk->model ?? 'Fluted Glass' }}
                                    </p>

                                    <div class="summary-product-price">

                                        <small>
                                            {{ $rupiah($produk->harga) }} / unit
                                        </small>

                                        <strong>
                                            {{ $rupiah($hargaTotal) }}
                                        </strong>

                                    </div>

                                </div>

                            </article>

                        @endforeach

                    </div>


                    {{-- PERHITUNGAN --}}
                    <div class="summary-calculation">

                        <div class="summary-row">

                            <span>
                                Subtotal Produk ({{ $totalUnit }} unit)
                            </span>

                            <strong>
                                {{ $rupiah($subtotal) }}
                            </strong>

                        </div>


                        <div class="summary-row">

                            <span>

                                Ongkos Kirim

                                <i
                                    class="bi bi-question-circle"
                                    title="Ongkir berdasarkan jarak pengiriman."
                                ></i>

                            </span>

                            <strong data-ongkir-nominal>
                                Belum dihitung
                            </strong>

                        </div>


                        <div class="summary-row">

                            <span>
                                Biaya Proteksi & Packing Kayu
                            </span>

                            <strong class="free-price">
                                Gratis
                            </strong>

                        </div>

                    </div>


                    {{-- TOTAL --}}
                    <div class="summary-grand-total">

                        <div>

                            <span>TOTAL PEMBAYARAN</span>

                            <small>
                                Sudah termasuk PPN 11% & ongkir.
                            </small>

                        </div>

                        <strong
                            data-ongkir-total
                            data-subtotal="{{ $subtotal }}"
                        >
                            —
                        </strong>

                    </div>


                    {{-- MIDTRANS --}}
                    <button
                        type="submit"
                        class="checkout-pay-button"
                        id="checkoutPayButton"
                    >

                        <i class="bi bi-lock"></i>

                        Lanjut ke Midtrans

                        <i class="bi bi-arrow-right"></i>

                    </button>

                    <p class="checkout-payment-note">

                        <i class="bi bi-patch-check"></i>

                        Didukung metode QRIS, Virtual Account
                        BCA/Mandiri/BRI, dan Kartu Kredit.

                    </p>


                    {{-- KEAMANAN --}}
                    <div class="checkout-secure">

                        <span>
                            <i class="secure-dot"></i>
                            Midtrans Secure Checkout
                        </span>

                        <div>
                            <i class="bi bi-credit-card"></i>
                            <i class="bi bi-bank"></i>
                            <i class="bi bi-qr-code"></i>
                        </div>

                    </div>

                </section>


                {{-- BANTUAN --}}
                <div class="checkout-help">

                    <div>
                        <i class="bi bi-headset"></i>

                        <span>
                            <strong>Butuh bantuan pesanan?</strong>
                            <small>Tim Konsultasi ALKA siap mendampingi 24/7</small>
                        </span>
                    </div>

                    <a href="#" class="checkout-chat-button">
                        Chat Admin
                    </a>

                </div>

            </aside>

        </div>

    </form>

</div>

@endsection


@push('scripts')

{{-- Script pencarian lokasi dan perhitungan ongkir --}}
<script src="{{ asset('js/ongkir.js') }}" defer></script>

<script>
document.getElementById('checkoutForm').addEventListener('submit', function () {

    const button = document.getElementById('checkoutPayButton');

    button.disabled = true;

    button.innerHTML =
        '<i class="bi bi-arrow-repeat"></i> Memproses Pengajuan...';

});
</script>

@endpush