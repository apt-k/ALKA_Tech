@php

    $jenisForm = $jenis ?? 'standar';

    $standar = $jenisForm === 'standar';

    $profil = $jenisForm === 'profil';

    $bolehEdit = !$profil || ($modeEdit ?? false);


    // Menyesuaikan class berdasarkan halaman
    $fieldClass = $profil
        ? 'profil-form-group'
        : ($standar
            ? 'checkout-field'
            : 'custom-form-group');

    $inputClass = $profil
        ? 'profil-input-wrap'
        : ($standar
            ? 'checkout-input-wrap'
            : 'custom-input-wrap');

    $textareaClass = $profil
        ? 'profil-textarea'
        : ($standar
            ? 'checkout-textarea-wrap'
            : 'custom-textarea-wrap');

    $errorClass = $profil
        ? 'profil-error'
        : ($standar
            ? 'checkout-error-text'
            : 'custom-error');

    $labelClass = $profil
        ? 'profil-label-row'
        : ($standar
            ? 'checkout-label-row'
            : '');

    $buttonClass = $standar
        ? 'checkout-pay-button'
        : 'custom-submit-button';

    $alamatId = $profil
        ? 'alamatCustomer'
        : ($standar
            ? 'alamat'
            : 'alamatPengiriman');


    // Mengambil alamat dari model Customer
    $alamatTersimpan =
        \App\Models\Customer::pecahAlamat(
            $customer->alamat ?? null
        );


    // Mengambil nilai default setiap field
    $nilaiAlamat = function ($field) use (
        $alamatTersimpan,
        $profil,
        $bolehEdit
    ) {

        $nilai = $alamatTersimpan[$field] ?? '';

        if ($profil && !$bolehEdit) {
            return $nilai;
        }

        return old($field, $nilai);
    };


    // Daftar informasi wilayah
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
    @if ($profil)

        class="profil-address-fields"

    @else

        data-ongkir-widget

        data-url-cari="{{ route('ongkir.cari') }}"

        data-url-hitung="{{ route('ongkir.hitung') }}"

    @endif
>

    {{-- INFORMASI WILAYAH --}}
    <div
        @if ($profil)

            class="profil-alamat-grid"

        @else

            style="
                display: grid;
                grid-template-columns:
                    repeat(auto-fit, minmax(135px, 1fr));
                gap: 0 12px;
            "

        @endif
    >

        @foreach ($wilayah as $field)

            <div class="{{ $fieldClass }}">

                <div class="{{ $labelClass }}">

                    <label for="{{ $field['nama'] }}">

                        {{ $field['label'] }}

                    </label>

                </div>

                <div class="{{ $inputClass }}">

                    <input
                        type="text"
                        name="{{ $field['nama'] }}"
                        id="{{ $field['nama'] }}"
                        value="{{ $nilaiAlamat($field['nama']) }}"
                        placeholder="{{ $field['placeholder'] }}"
                        maxlength="100"
                        @readonly(!$bolehEdit)

                        @unless ($profil)

                            data-ongkir-field
                            required

                        @endunless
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


    @if ($profil)

        <div class="profil-alamat-grid">

    @endif


    {{-- KODE POS --}}
    <div class="{{ $fieldClass }}">

        <div class="{{ $labelClass }}">

            <label for="kode_pos">

                Kode Pos

            </label>

        </div>

        <div class="{{ $inputClass }}">

            <input
                type="text"
                name="kode_pos"
                id="kode_pos"
                value="{{ $nilaiAlamat('kode_pos') }}"
                placeholder="Masukkan 5 digit kode pos"
                inputmode="numeric"
                pattern="[0-9]{5}"
                maxlength="5"
                @readonly(!$bolehEdit)

                @unless ($profil)

                    data-ongkir-field
                    required

                @endunless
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

        <div class="{{ $labelClass }}">

            <label for="lokasi_umum">

                Nama Jalan / Lokasi Umum

            </label>

        </div>

        <div class="{{ $inputClass }}">

            <input
                type="text"
                name="lokasi_umum"
                id="lokasi_umum"
                value="{{ $nilaiAlamat('lokasi_umum') }}"
                placeholder="Nama jalan atau lokasi umum"
                maxlength="150"
                @readonly(!$bolehEdit)

                @unless ($profil)

                    data-ongkir-field
                    required

                @endunless
            >

            <i class="bi bi-signpost"></i>

        </div>

        <small class="{{ $profil ? 'profil-help' : '' }}">

            Gunakan nama jalan atau lokasi umum yang
            sesuai dengan tujuan pengiriman.

        </small>

        @error('lokasi_umum')

            <small class="{{ $errorClass }}">

                {{ $message }}

            </small>

        @enderror

    </div>


    @if ($profil)

        </div>

    @endif


    {{-- ALAMAT LENGKAP --}}
    <div class="{{ $fieldClass }}">

        <div class="{{ $labelClass }}">

            <label for="{{ $alamatId }}">

                Alamat Pengiriman & Pemasangan

            </label>

        </div>

        <div class="{{ $inputClass }} {{ $textareaClass }}">

            <textarea
                name="alamat"
                id="{{ $alamatId }}"
                rows="{{ $standar ? 4 : 3 }}"
                maxlength="{{ $profil
                    ? 255
                    : ($standar ? 2000 : 1000) }}"
                placeholder="Nomor rumah, RT/RW, patokan dan detail alamat pengiriman"
                @readonly(!$bolehEdit)

                @unless ($profil)

                    data-ongkir-field
                    required

                @endunless
            >{{ $nilaiAlamat('alamat') }}</textarea>

            <i class="bi bi-geo-alt"></i>

        </div>

        @error('alamat')

            <small class="{{ $errorClass }}">

                {{ $message }}

            </small>

        @enderror

        @if ($profil)

            <small class="profil-help">

                Alamat dapat digunakan kembali saat
                pengajuan pemesanan. Total informasi alamat
                maksimal 255 karakter.

            </small>

        @endif

    </div>


    {{-- PENCARIAN DAN PERHITUNGAN ONGKIR --}}
    {{-- HANYA UNTUK PEMESANAN STANDAR DAN KUSTOM --}}
    @unless ($profil)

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

            <div class="{{ $labelClass }}">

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

    @endunless

</div>