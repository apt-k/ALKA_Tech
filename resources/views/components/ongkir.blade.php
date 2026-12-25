@php

    $standar = ($jenis ?? 'standar') === 'standar';

    $fieldClass = $standar
        ? 'checkout-field'
        : 'custom-form-group';

    $inputClass = $standar
        ? 'checkout-input-wrap'
        : 'custom-input-wrap';

    $textareaClass = $standar
        ? 'checkout-textarea-wrap'
        : 'custom-textarea-wrap';

    $errorClass = $standar
        ? 'checkout-error-text'
        : 'custom-error';

    $buttonClass = $standar
        ? 'checkout-pay-button'
        : 'custom-submit-button';

    $alamatId = $standar
        ? 'alamat'
        : 'alamatPengiriman';

    $wilayah = [

        [
            'nama' => 'provinsi',
            'label' => 'Provinsi',
            'placeholder' => 'Contoh: DI Yogyakarta',
        ],

        [
            'nama' => 'kabupaten',
            'label' => 'Kabupaten / Kota',
            'placeholder' => 'Contoh: Sleman',
        ],

        [
            'nama' => 'kecamatan',
            'label' => 'Kecamatan',
            'placeholder' => 'Contoh: Depok',
        ],

        [
            'nama' => 'kelurahan',
            'label' => 'Kelurahan / Desa',
            'placeholder' => 'Contoh: Caturtunggal',
        ],

    ];

@endphp

<div
    data-ongkir-widget

    data-url-cari="{{ route('ongkir.cari') }}"

    data-url-hitung="{{ route('ongkir.hitung') }}"
>

    {{-- INFORMASI WILAYAH --}}
    <div style="
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(135px, 1fr));
        gap: 0 12px;
    ">

        @foreach ($wilayah as $field)

            <div class="{{ $fieldClass }}">

                <div class="{{ $standar
                    ? 'checkout-label-row'
                    : '' }}">

                    <label for="{{ $field['nama'] }}">

                        {{ $field['label'] }}

                    </label>

                </div>

                <div class="{{ $inputClass }}">

                    <input
                        type="text"
                        name="{{ $field['nama'] }}"
                        id="{{ $field['nama'] }}"
                        value="{{ old($field['nama']) }}"
                        placeholder="{{ $field['placeholder'] }}"
                        maxlength="100"
                        data-ongkir-field
                        required
                    >

                    <i class="bi bi-geo-alt"></i>

                </div>

                @error($field['nama'])

                    <small class="{{ $errorClass }}">

                        {{ $message }}

                    </small>

                @enderror

            </div>

        @endforeach

    </div>


    {{-- KODE POS --}}
    <div class="{{ $fieldClass }}">

        <div class="{{ $standar
            ? 'checkout-label-row'
            : '' }}">

            <label for="kode_pos">

                Kode Pos

            </label>

        </div>

        <div class="{{ $inputClass }}">

            <input
                type="text"
                name="kode_pos"
                id="kode_pos"
                value="{{ old('kode_pos') }}"
                placeholder="Masukkan 5 digit kode pos"
                inputmode="numeric"
                pattern="[0-9]{5}"
                maxlength="5"
                data-ongkir-field
                required
            >

            <i class="bi bi-mailbox"></i>

        </div>

        @error('kode_pos')

            <small class="{{ $errorClass }}">

                {{ $message }}

            </small>

        @enderror

    </div>


    {{-- NAMA JALAN / LOKASI UMUM --}}
    <div class="{{ $fieldClass }}">

        <div class="{{ $standar
            ? 'checkout-label-row'
            : '' }}">

            <label for="lokasi_umum">

                Nama Jalan / Lokasi Umum

            </label>

        </div>

        <div class="{{ $inputClass }}">

            <input
                type="text"
                name="lokasi_umum"
                id="lokasi_umum"
                value="{{ old('lokasi_umum') }}"
                placeholder="Nama jalan atau titik antar umum"
                maxlength="150"
                data-ongkir-field
                required
            >

            <i class="bi bi-signpost"></i>

        </div>

        <small>

            Gunakan nama jalan atau lokasi umum yang
            sesuai dengan tujuan pengiriman.

        </small>

        @error('lokasi_umum')

            <small class="{{ $errorClass }}">

                {{ $message }}

            </small>

        @enderror

    </div>


    {{-- ALAMAT LENGKAP --}}
    <div class="{{ $fieldClass }}">

        <div class="{{ $standar
            ? 'checkout-label-row'
            : '' }}">

            <label for="{{ $alamatId }}">

                Alamat Pengiriman & Pemasangan

            </label>

        </div>

        <div class="{{ $inputClass }} {{ $textareaClass }}">

            <textarea
                name="alamat"
                id="{{ $alamatId }}"
                rows="{{ $standar ? 4 : 3 }}"
                maxlength="{{ $standar ? 2000 : 1000 }}"
                placeholder="Nomor rumah, RT/RW, dan detail alamat pengiriman"
                data-ongkir-field
                required
            >{{ old('alamat', $customer->alamat ?? '') }}</textarea>

            <i class="bi bi-geo-alt"></i>

        </div>

        @error('alamat')

            <small class="{{ $errorClass }}">

                {{ $message }}

            </small>

        @enderror

    </div>


    {{-- TOMBOL CARI LOKASI --}}
    <div class="{{ $fieldClass }}">

        <button
            type="button"
            class="{{ $buttonClass }}"
            data-ongkir-cari
            style="width: 100%;"
        >

            <i class="bi bi-search"></i>

            Cari Lokasi Pengiriman

        </button>

    </div>


    {{-- HASIL PENCARIAN --}}
    <div
        class="{{ $fieldClass }}"
        data-ongkir-hasil
        hidden
    >

        <div class="{{ $standar
            ? 'checkout-label-row'
            : '' }}">

            <label for="pilihanLokasi">

                Pilih Lokasi Pengiriman

            </label>

        </div>

        <select
            name="titik_kirim"
            id="pilihanLokasi"
            data-ongkir-pilihan
            required
            disabled
            style="
                width: 100%;
                min-height: 42px;
                padding: 10px;
                background: #f0f1fc;
                border: 1px solid transparent;
                border-radius: 8px;
                font-family: inherit;
                color: #142d4f;
            "
        >

            <option value="">

                Pilih lokasi yang sesuai

            </option>

        </select>


        <div style="margin-top: 8px;">

            <small data-ongkir-jenis></small>

            <a
                data-ongkir-maps
                target="_blank"
                rel="noopener noreferrer"
                hidden
            >

                <i class="bi bi-map"></i>

                Periksa lokasi di Google Maps

            </a>

        </div>

        <small>

            Pastikan lokasi yang dipilih sesuai dengan
            titik pengiriman yang disepakati.

        </small>


        <div style="margin-top: 10px;">

            <button
                type="button"
                class="{{ $buttonClass }}"
                data-ongkir-hitung
                style="width: 100%;"
                disabled
            >

                <i class="bi bi-calculator"></i>

                Hitung Ongkos Kirim

            </button>

        </div>

    </div>


    {{-- STATUS PERHITUNGAN --}}
    <small
        data-ongkir-pesan
        role="status"
        aria-live="polite"
    >

        Lengkapi alamat dan cari lokasi pengiriman.

    </small>

    @error('titik_kirim')

        <small class="{{ $errorClass }}">

            {{ $message }}

        </small>

    @enderror


    {{-- ATRIBUSI SUMBER PETA --}}
    <div style="margin: 8px 0 12px;">

        <small>

            Sumber lokasi dan jarak:

            <a
                href="https://openrouteservice.org/"
                target="_blank"
                rel="noopener noreferrer"
            >

                HeiGIT / openrouteservice

            </a>

            ·

            <a
                href="https://www.openstreetmap.org/copyright"
                target="_blank"
                rel="noopener noreferrer"
            >

                © OpenStreetMap contributors

            </a>

        </small>

    </div>

</div>