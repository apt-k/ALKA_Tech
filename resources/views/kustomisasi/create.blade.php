@extends('layouts.app')

@section('title', 'Kustomisasi Produk')

@section('content')

<div class="custom-page">
    <div class="wrap">

        {{-- JUDUL HALAMAN --}}
        <div class="custom-heading">

            <div class="custom-eyebrow">
                <span>MODUL CUSTOM</span>
                <small>Seri Architectural Joinery 04</small>
            </div>

            <h1>Kustomisasi Produk</h1>

            <p>
                Pilihan dapat dicoba di halaman ini.
                Pengajuan berikut akan disimpan untuk ditinjau admin.
                Harga akhir akan ditentukan melalui penawaran.
            </p>

        </div>


        {{-- FORM UTAMA --}}
        <form
            action="{{ route('kustomisasi.store', $produk->id_produk) }}"
            method="POST"
            id="customForm"
        >

            @csrf

            <div class="custom-layout">

                {{-- KOLOM KIRI --}}
                <div class="custom-left">

                    <div class="custom-main-card">

                        {{-- INFORMASI PRODUK --}}
                        <div class="custom-product-heading">

                            <div>
                                <h2>{{ $produk->nama_produk }}</h2>

                                <p>
                                    {{ $produk->deskripsi
                                        ?: 'Aluminium Frame Precision & Fluted Glass Architectural' }}
                                </p>
                            </div>

                            <span class="custom-fit">
                                <i class="bi bi-patch-check"></i>
                                Custom Fit
                            </span>

                        </div>


                        {{-- FOTO PRODUK --}}
                        <div class="custom-product-image">

                            @if ($produk->foto_url)

                                <img
                                    src="{{ $produk->foto_url }}"
                                    alt="{{ $produk->nama_produk }}"
                                >

                            @else

                                <div class="custom-image-placeholder">
                                    <i class="bi bi-image"></i>
                                    <span>Foto produk belum tersedia</span>
                                </div>

                            @endif


                            <div class="custom-image-tags">

                                <span>Tampak Produk</span>

                                <span id="imageColor">
                                    Finish: Silver
                                </span>

                            </div>

                            <div class="custom-image-size">
                                <i class="bi bi-arrows-angle-expand"></i>
                                <span id="imageSize">
                                    120 x 50 x 180 cm
                                </span>
                            </div>

                        </div>


                        {{-- INFORMASI FOTO --}}
                        <div class="custom-image-note">
                            <i class="bi bi-info-circle"></i>

                            Klik pilihan untuk mencoba alternatif
                            pada konfigurasi produk.
                        </div>


                        {{-- PILIHAN UKURAN --}}
                        <div class="custom-section">

                            <div class="custom-section-heading">

                                <h3>
                                    <i class="bi bi-rulers"></i>
                                    Ukuran (P × L × T)
                                </h3>

                                <small>Standar presisi ruang</small>

                            </div>


                            <div class="custom-choice-grid">

                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="opsi_ukuran"
                                        value="120 x 50 x 180 cm"
                                        checked
                                    >

                                    <span class="custom-choice-card">
                                        <strong>120 x 50 x 180 cm</strong>
                                        <small>Standar 2 Pintu / Kamar</small>
                                    </span>

                                </label>


                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="opsi_ukuran"
                                        value="150 x 50 x 200 cm"
                                    >

                                    <span class="custom-choice-card">
                                        <strong>150 x 50 x 200 cm</strong>
                                        <small>Kapasitas Luas 3 Pintu</small>
                                    </span>

                                </label>


                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="opsi_ukuran"
                                        value="custom"
                                    >

                                    <span class="custom-choice-card">
                                        <strong>Dimensi Custom</strong>
                                        <small>Konsultasi teknisi</small>
                                    </span>

                                </label>

                            </div>


                            {{-- INPUT UKURAN CUSTOM --}}
                            <div
                                class="custom-extra-size"
                                id="customSizeField"
                                hidden
                            >

                                <label for="ukuranCustomInput">
                                    Masukkan Ukuran Custom (P × L × T)
                                </label>

                                <input
                                    type="text"
                                    name="ukuran_custom"
                                    id="ukuranCustomInput"
                                    value="{{ old('ukuran_custom') }}"
                                    placeholder="Contoh: 180 x 60 x 240 cm"
                                    maxlength="100"
                                >

                                <small>
                                    Tuliskan ukuran dalam centimeter.
                                </small>

                                @error('ukuran_custom')
                                    <span class="custom-error">{{ $message }}</span>
                                @enderror

                            </div>

                        </div>


                        {{-- MODEL PINTU --}}
                        <div class="custom-section">

                            <div class="custom-section-heading">

                                <h3>
                                    <i class="bi bi-door-closed"></i>
                                    Model Pintu Lemari
                                </h3>

                                <small>Sistem buka-tutup</small>

                            </div>


                            <div class="custom-model-grid">

                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="model"
                                        value="Pintu Geser"
                                        checked
                                    >

                                    <span class="custom-model-card">
                                        <i class="bi bi-arrow-left-right"></i>
                                        Pintu Geser
                                    </span>

                                </label>


                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="model"
                                        value="Pintu Kaca Buka"
                                    >

                                    <span class="custom-model-card">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                        Pintu Kaca Buka
                                    </span>

                                </label>


                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="model"
                                        value="Pintu Lipat"
                                    >

                                    <span class="custom-model-card">
                                        <i class="bi bi-layout-sidebar"></i>
                                        Pintu Lipat
                                    </span>

                                </label>

                            </div>

                        </div>


                        {{-- WARNA FINISH --}}
                        <div class="custom-section">

                            <div class="custom-section-heading">

                                <h3>
                                    <i class="bi bi-palette"></i>
                                    Warna Finish Aluminium
                                </h3>

                                <small id="selectedColor">
                                    Silver Anodized
                                </small>

                            </div>


                            <div class="custom-color-grid">

                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="warna"
                                        value="Silver"
                                        checked
                                    >

                                    <span class="custom-color-card">

                                        <span class="color-circle silver">
                                            <i class="bi bi-check"></i>
                                        </span>

                                        <strong>Silver</strong>

                                    </span>

                                </label>


                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="warna"
                                        value="Hitam Doff"
                                    >

                                    <span class="custom-color-card">

                                        <span class="color-circle black">
                                            <i class="bi bi-check"></i>
                                        </span>

                                        <strong>Hitam Doff</strong>

                                    </span>

                                </label>


                                <label class="custom-choice">

                                    <input
                                        type="radio"
                                        name="warna"
                                        value="Dark Bronze"
                                    >

                                    <span class="custom-color-card">

                                        <span class="color-circle bronze">
                                            <i class="bi bi-check"></i>
                                        </span>

                                        <strong>Dark Bronze</strong>

                                    </span>

                                </label>

                            </div>

                        </div>


                        {{-- CATATAN TAMBAHAN --}}
                        <div class="custom-section">

                            <div class="custom-section-heading">

                                <h3>
                                    <i class="bi bi-pencil-square"></i>
                                    Catatan Tambahan
                                </h3>

                                <small>Opsional instruksi bengkel</small>

                            </div>

                            <textarea
                                name="keterangan"
                                id="customNote"
                                rows="3"
                                maxlength="2000"
                                placeholder="Contoh: Tambahan kaca di bagian dalam"
                            >{{ old('keterangan') }}</textarea>

                            @error('keterangan')
                                <span class="custom-error">{{ $message }}</span>
                            @enderror

                        </div>

                    </div>


                    {{-- RINGKASAN PENGAJUAN --}}
                    <div class="custom-summary-card">

                        <div class="custom-summary-heading">

                            <h2>
                                <i class="bi bi-receipt"></i>
                                Ringkasan pengajuan
                            </h2>

                            <span class="custom-draft">
                                Pengajuan Kustom
                            </span>

                        </div>


                        <div class="custom-summary-content">

                            <div class="custom-summary-row">
                                <span>Item:</span>

                                <strong>
                                    {{ $produk->nama_produk }} · 1 unit
                                </strong>
                            </div>


                            <div class="custom-summary-row">
                                <span>Dimensi:</span>

                                <strong id="summarySize">
                                    120 x 50 x 180 cm
                                </strong>
                            </div>


                            <div class="custom-summary-row">
                                <span>Model Pintu:</span>

                                <strong id="summaryModel">
                                    Pintu Geser
                                </strong>
                            </div>


                            <div class="custom-summary-row">
                                <span>Finishing:</span>

                                <strong id="summaryColor">
                                    Silver
                                </strong>
                            </div>


                            <div class="custom-summary-row summary-note">
                                <span>Spesifikasi Catatan:</span>

                                <strong id="summaryNote">
                                    Tidak ada
                                </strong>
                            </div>

                        </div>


                        {{-- INFORMASI HARGA --}}
                        <div class="custom-price-info">

                            <i class="bi bi-lock"></i>

                            <div>

                                <strong>
                                    Harga akhir menunggu penawaran admin.
                                    Belum ada pembayaran.
                                </strong>

                                <p>
                                    Estimasi resmi dan invoice rincian teknis
                                    akan diberikan setelah admin memverifikasi
                                    spesifikasi kustomisasi.
                                </p>

                            </div>

                        </div>


                        {{-- TOMBOL --}}
                        <div class="custom-action">

                            <button
                                type="submit"
                                class="custom-submit-button"
                            >
                                Lanjutkan pengajuan
                                <i class="bi bi-arrow-right"></i>
                            </button>

                            <a
                                href="{{ route('katalog.index', $produk->id_produk) }}"
                                class="custom-cancel-button"
                            >
                                Batal
                            </a>

                        </div>

                    </div>

                </div>


                {{-- KOLOM KANAN --}}
                <aside class="custom-right">

                    <div class="custom-customer-card">

                        <div class="custom-customer-heading">

                            <h2>
                                <i class="bi bi-person-vcard"></i>
                                Data pelanggan
                            </h2>

                            <p>
                                Lengkapi informasi untuk simulasi pemesanan.
                            </p>

                        </div>


                        {{-- NAMA --}}
                        <div class="custom-form-group">

                            <label for="namaPenerima">
                                Nama Lengkap
                            </label>

                            <div class="custom-input-wrap">

                                <input
                                    type="text"
                                    id="namaPenerima"
                                    name="nama_penerima"
                                    value="{{ old('nama_penerima', $customer->nama_customer) }}"
                                    placeholder="Masukkan nama lengkap"
                                    required
                                >

                                <i class="bi bi-shield-check"></i>

                            </div>

                            @error('nama_penerima')
                                <span class="custom-error">{{ $message }}</span>
                            @enderror

                        </div>


                        {{-- NOMOR TELEPON --}}
                        <div class="custom-form-group">

                            <label for="nomorTelepon">
                                Nomor Telepon (WhatsApp)
                            </label>

                            <div class="custom-input-wrap">

                                <input
                                    type="tel"
                                    id="nomorTelepon"
                                    name="no_hp"
                                    value="{{ old('no_hp', $customer->no_hp) }}"
                                    placeholder="0812 0000 0000"
                                    required
                                >

                                <i class="bi bi-telephone"></i>

                            </div>

                            @error('no_hp')
                                <span class="custom-error">{{ $message }}</span>
                            @enderror

                        </div>


                        {{-- ALAMAT --}}
                        <div class="custom-form-group">

                            <label for="alamatPengiriman">
                                Alamat Pengiriman & Pemasangan
                            </label>

                            <div class="custom-input-wrap custom-textarea-wrap">

                                <textarea
                                    id="alamatPengiriman"
                                    name="alamat"
                                    rows="3"
                                    placeholder="Masukkan alamat lengkap"
                                    required
                                >{{ old('alamat', $customer->alamat) }}</textarea>

                                <i class="bi bi-geo-alt"></i>

                            </div>

                            @error('alamat')
                                <span class="custom-error">{{ $message }}</span>
                            @enderror

                        </div>


                        {{-- ESTIMASI ONGKIR --}}
                        <div class="custom-shipping-card">

                            <div class="shipping-title">

                                <span>
                                    <i class="bi bi-truck"></i>
                                    Estimasi ongkir
                                </span>

                                <strong>Rp 30.000</strong>

                            </div>

                            <div class="shipping-description">

                                <em>
                                    *Ongkir naik setiap 10km dari titik toko
                                </em>

                                <span>Radius ≤ 10 km</span>

                            </div>

                        </div>


                        {{-- INFORMASI --}}
                        <div class="custom-data-note">

                            <i class="bi bi-calendar-check"></i>

                            Spesifikasi dan data ini akan dibawa ke pengajuan pesanan.

                        </div>


                        {{-- GARANSI --}}
                        <div class="custom-benefits">

                            <div>
                                <i class="bi bi-tools"></i>

                                <span>
                                    <strong>Fabrikasi Sendiri</strong>
                                    <small>Presisi bengkel</small>
                                </span>
                            </div>


                            <div>
                                <i class="bi bi-building-check"></i>

                                <span>
                                    <strong>Garansi Rangka</strong>
                                    <small>Anti karat & rayap</small>
                                </span>
                            </div>

                        </div>

                    </div>

                </aside>

            </div>

        </form>

    </div>
</div>

@endsection


{{-- JAVASCRIPT --}}
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    const ukuranRadios = document.querySelectorAll(
        'input[name="opsi_ukuran"]'
    );

    const modelRadios = document.querySelectorAll(
        'input[name="model"]'
    );

    const warnaRadios = document.querySelectorAll(
        'input[name="warna"]'
    );

    const customSizeField = document.getElementById('customSizeField');
    const customSizeInput = document.getElementById('ukuranCustomInput');

    const summarySize = document.getElementById('summarySize');
    const summaryModel = document.getElementById('summaryModel');
    const summaryColor = document.getElementById('summaryColor');
    const summaryNote = document.getElementById('summaryNote');

    const imageSize = document.getElementById('imageSize');
    const imageColor = document.getElementById('imageColor');
    const selectedColor = document.getElementById('selectedColor');

    const noteInput = document.getElementById('customNote');


    // Memperbarui ringkasan ukuran
    function updateSize() {

        const selected = document.querySelector(
            'input[name="opsi_ukuran"]:checked'
        );

        const isCustom = selected.value === 'custom';

        customSizeField.hidden = !isCustom;
        customSizeInput.required = isCustom;

        let ukuran = selected.value;

        if (isCustom) {
            ukuran = customSizeInput.value.trim()
                || 'Tentukan ukuran custom';
        }

        summarySize.textContent = ukuran;
        imageSize.textContent = ukuran;
    }


    // Memperbarui ringkasan model
    function updateModel() {

        const selected = document.querySelector(
            'input[name="model"]:checked'
        );

        summaryModel.textContent = selected.value;
    }


    // Memperbarui ringkasan warna
    function updateColor() {

        const selected = document.querySelector(
            'input[name="warna"]:checked'
        );

        summaryColor.textContent = selected.value;
        imageColor.textContent = 'Finish: ' + selected.value;

        let labelWarna = selected.value;

        if (selected.value === 'Silver') {
            labelWarna = 'Silver Anodized';
        }

        selectedColor.textContent = labelWarna;
    }


    // Memperbarui catatan
    function updateNote() {

        summaryNote.textContent =
            noteInput.value.trim() || 'Tidak ada';
    }


    // Event ukuran
    ukuranRadios.forEach(function (radio) {

        radio.addEventListener('change', updateSize);

    });


    customSizeInput.addEventListener('input', updateSize);


    // Event model
    modelRadios.forEach(function (radio) {

        radio.addEventListener('change', updateModel);

    });


    // Event warna
    warnaRadios.forEach(function (radio) {

        radio.addEventListener('change', updateColor);

    });


    // Event catatan
    noteInput.addEventListener('input', updateNote);


    // Tampilan awal
    updateSize();
    updateModel();
    updateColor();
    updateNote();

});
</script>

@endpush