@extends('layouts.admin')

@section('title', 'Profil Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-profil.css') }}">
@endpush

@section('content')

@php
    $akunErrors = $errors->getBag('akun');
    $sandiErrors = $errors->getBag('sandi');
    $usahaErrors = $errors->getBag('usaha');

    if ($usahaErrors->any()) {
        $tab = 'usaha';
    } elseif ($akunErrors->any() || $sandiErrors->any()) {
        $tab = 'akun';
    }
@endphp

<div class="profil-page">

    <div class="page-head">
        <div>
            <div class="crumbs">
                PENGATURAN SISTEM
                <i class="bi bi-chevron-right"></i>
                <b>PROFIL &amp; USAHA</b>
            </div>

            <h1>Profil Admin &amp; Informasi Usaha</h1>

            <p class="sub">
                Kelola data akun administrator dan informasi
                usaha yang ditampilkan kepada pelanggan.
            </p>
        </div>
    </div>

    <!-- Navigasi tab -->
    <nav class="profil-tabs">

        <a href="{{ route('admin.profil.index') }}"
           class="{{ $tab === 'akun' ? 'on' : '' }}">

            <i class="bi bi-person-gear"></i>
            Pengaturan Akun Admin

        </a>

        <a href="{{ route('admin.profil.index', ['tab' => 'usaha']) }}"
           class="{{ $tab === 'usaha' ? 'on' : '' }}">

            <i class="bi bi-shop"></i>
            Informasi Tentang Usaha

        </a>

    </nav>

    @if($tab === 'akun')

    <!-- TAB PROFIL ADMIN -->
    <div class="profil-grid">

        <!-- Identitas admin -->
        <aside class="card profil-card">

            <div class="profil-card-title">
                <h2>Identitas Administrator</h2>
                <span class="badge b-ok">Akun Aktif</span>
            </div>

            <div class="profil-body profil-center">

                <div class="profil-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>

                <h3>{{ $admin->nama_admin }}</h3>

                <p class="profil-muted">
                    ID Admin: {{ $admin->id_admin }}
                </p>

                <div class="profil-role">
                    <i class="bi bi-shield-lock"></i>
                    ADMINISTRATOR
                </div>

                <div class="profil-separator"></div>

                <p class="profil-muted">
                    Username
                </p>

                <strong>{{ $admin->username }}</strong>

                <div class="profil-separator"></div>

                <p class="profil-muted">
                    Nomor Telepon
                </p>

                <strong>{{ $admin->no_hp ?? '-' }}</strong>

                <div class="profil-note">
                    <i class="bi bi-shield-check"></i>

                    <div>
                        <strong>Keamanan Akun</strong>
                        <p>
                            Gunakan kata sandi yang kuat untuk
                            menjaga keamanan akun administrator.
                        </p>
                    </div>
                </div>

            </div>
        </aside>

        <div class="profil-col">

            <!-- Form perubahan akun -->
            <section class="card profil-card">

                <div class="profil-card-title">
                    <div>
                        <h2>Data Kredensial Administrator</h2>

                        <p class="profil-muted">
                            Kelola informasi akun administrator.
                        </p>
                    </div>
                </div>

                <form method="POST"
                      action="{{ route('admin.profil.akun.update') }}"
                      class="profil-body">

                    @csrf
                    @method('PATCH')

                    @if($akunErrors->any())
                        <div class="alert alert-error">
                            {{ $akunErrors->first() }}
                        </div>
                    @endif

                    <div class="profil-fields">

                        <div class="profil-field">
                            <label for="nama_admin">
                                Nama Lengkap Admin <b>*</b>
                            </label>

                            <div class="profil-input">
                                <i class="bi bi-person-vcard"></i>

                                <input type="text"
                                       id="nama_admin"
                                       name="nama_admin"
                                       value="{{ old('nama_admin', $admin->nama_admin) }}"
                                       maxlength="100"
                                       required>
                            </div>
                        </div>

                        <div class="profil-field">
                            <label for="username">
                                Username Sistem <b>*</b>
                            </label>

                            <div class="profil-input">
                                <i class="bi bi-at"></i>

                                <input type="text"
                                       id="username"
                                       name="username"
                                       value="{{ old('username', $admin->username) }}"
                                       maxlength="50"
                                       required>
                            </div>
                        </div>

                        <div class="profil-field">
                            <label for="no_hp">
                                Nomor Telepon / WhatsApp <b>*</b>
                            </label>

                            <div class="profil-input">
                                <i class="bi bi-telephone"></i>

                                <input type="tel"
                                       id="no_hp"
                                       name="no_hp"
                                       value="{{ old('no_hp', $admin->no_hp) }}"
                                       maxlength="16"
                                       required>
                            </div>
                        </div>

                    </div>

                    <div class="profil-actions">

                        <a href="{{ route('admin.profil.index') }}"
                           class="btn btn-white">
                            Atur Ulang
                        </a>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-floppy"></i>
                            Simpan Perubahan Akun
                        </button>

                    </div>

                </form>
            </section>

            <!-- Form perubahan kata sandi -->
            <section class="card profil-card">

                <div class="profil-card-title">
                    <div>
                        <h2>
                            <i class="bi bi-shield-lock"></i>
                            Ubah Kata Sandi Akun
                        </h2>

                        <p class="profil-muted">
                            Perbarui kata sandi akun administrator.
                        </p>
                    </div>
                </div>

                <form method="POST"
                      action="{{ route('admin.profil.password.update') }}"
                      class="profil-body">

                    @csrf
                    @method('PATCH')

                    @if($sandiErrors->any())
                        <div class="alert alert-error">
                            {{ $sandiErrors->first() }}
                        </div>
                    @endif

                    <div class="profil-fields">

                        @foreach([
                            ['current_password', 'Kata Sandi Saat Ini', 'current-password'],
                            ['password', 'Kata Sandi Baru', 'new-password'],
                            ['password_confirmation', 'Konfirmasi Kata Sandi Baru', 'new-password']
                        ] as [$field, $label, $autocomplete])

                            <div class="profil-field {{ $field === 'current_password' ? 'profil-wide' : '' }}">

                                <label for="{{ $field }}">
                                    {{ $label }} <b>*</b>
                                </label>

                                <div class="profil-password">

                                    <input type="password"
                                           name="{{ $field }}"
                                           id="{{ $field }}"
                                           autocomplete="{{ $autocomplete }}"
                                           placeholder="{{ $label }}"
                                           required>

                                    <button type="button"
                                            data-toggle-password="{{ $field }}"
                                            aria-label="Tampilkan kata sandi">

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                            </div>

                        @endforeach

                    </div>

                    <div class="profil-note">
                        <i class="bi bi-shield-check"></i>

                        <div>
                            <strong>Kriteria Keamanan Kata Sandi</strong>

                            <p>
                                Minimal 8 karakter dengan kombinasi
                                huruf besar, huruf kecil, angka,
                                dan simbol.
                            </p>
                        </div>
                    </div>

                    <div class="profil-actions">

                        <button type="reset" class="btn btn-white">
                            Batal
                        </button>

                        <button type="submit"
                                class="btn profil-btn-dark">

                            <i class="bi bi-key"></i>
                            Perbarui Kata Sandi

                        </button>

                    </div>

                </form>

            </section>

        </div>

    </div>

    @else

<!-- TAB INFORMASI TENTANG USAHA -->

<form method="POST"
      action="{{ route('admin.profil.usaha.update') }}"
      class="usaha-form">

    @csrf
    @method('PATCH')

    @if($usahaErrors->any())
        <div class="alert alert-error">
            {{ $usahaErrors->first() }}
        </div>
    @endif

    <div class="usaha-grid">

        <!-- KOLOM KIRI -->
        <div class="usaha-sidebar">

            <!-- Identitas dan visual usaha -->
            <section class="card usaha-card">

                <div class="usaha-card-header">
                    <h2>
                        <i class="bi bi-building"></i>
                        Identitas &amp; Visual Usaha
                    </h2>
                </div>

                <div class="usaha-card-body">

                    <div class="usaha-label">
                        LOGO PERUSAHAAN
                    </div>

                    <div class="usaha-logo">
                        <img src="{{ asset('images/logo.png') }}"
                             alt="Logo ALKA Tech">
                    </div>

                    <div class="usaha-divider"></div>

                    <div class="usaha-label">
                        FASILITAS PABRIK &amp; WORKSHOP
                    </div>

                    <div class="usaha-workshop">

                        @if(file_exists(public_path('images/workshop.jpg')))

                            <img src="{{ asset('images/workshop.jpg') }}"
                                 alt="Workshop ALKA Tech">

                            <div class="usaha-workshop-caption">
                                <small>WORKSHOP ALKA TECH</small>
                                <strong>
                                    Fabrikasi Aluminium &amp; Kaca
                                </strong>
                            </div>

                        @else

                            <div class="usaha-no-image">
                                <i class="bi bi-image"></i>
                                <p>Foto workshop belum tersedia</p>
                            </div>

                        @endif

                    </div>

                    <div class="usaha-divider"></div>

                    <div class="usaha-label">
                        IDENTITAS PERUSAHAAN
                    </div>

                    <div class="usaha-identity">
                        <h3>
                            {{ $usaha?->nama_usaha ?? 'ALKA Tech' }}
                        </h3>

                        <p>Aluminium &amp; Kaca</p>
                    </div>

                </div>
            </section>

            <!-- Ringkasan usaha -->
            <section class="card usaha-card">

                <div class="usaha-card-header">
                    <h2>
                        <i class="bi bi-clipboard-data"></i>
                        Ringkasan Usaha
                    </h2>
                </div>

                <div class="usaha-card-body">

                    <div class="usaha-summary-row">
                        <span>Nama Usaha</span>
                        <strong>
                            {{ $usaha?->nama_usaha ?? '-' }}
                        </strong>
                    </div>

                    <div class="usaha-summary-row">
                        <span>Nomor Telepon</span>
                        <strong>
                            {{ $usaha?->no_telepon ?? '-' }}
                        </strong>
                    </div>

                    <div class="usaha-summary-row">
                        <span>Email</span>
                        <strong>
                            {{ $usaha?->email ?? '-' }}
                        </strong>
                    </div>

                    <div class="usaha-summary-row">
                        <span>Diperbarui Oleh</span>
                        <strong>
                            {{ $usaha?->admin?->nama_admin ?? '-' }}
                        </strong>
                    </div>

                    <div class="usaha-summary-row">
                        <span>Terakhir Diperbarui</span>
                        <strong>
                            {{ $usaha?->updated_at?->format('d/m/Y H:i') ?? '-' }}
                        </strong>
                    </div>

                </div>
            </section>

        </div>

        <!-- KOLOM KANAN -->
        <section class="card usaha-card">

            <div class="usaha-card-header usaha-main-header">

                <div>
                    <h2>
                        Formulir Profil Publik Usaha
                    </h2>

                    <p>
                        Data informasi usaha yang ditampilkan
                        pada halaman Tentang Usaha pelanggan.
                    </p>
                </div>

                <span class="usaha-public">
                    <i class="bi bi-globe"></i>
                    Profil Publik
                </span>

            </div>

            <div class="usaha-card-body usaha-main-body">

                <!-- Nama usaha -->
                <div class="usaha-field">

                    <label for="nama_usaha">
                        Nama Entitas Usaha Resmi <b>*</b>
                    </label>

                    <input type="text"
                           name="nama_usaha"
                           id="nama_usaha"
                           maxlength="100"
                           value="{{ old('nama_usaha', $usaha?->nama_usaha) }}"
                           required>

                    @if($usahaErrors->has('nama_usaha'))
                        <small class="profil-error">
                            {{ $usahaErrors->first('nama_usaha') }}
                        </small>
                    @endif

                </div>

                <!-- Sejarah usaha -->
                <div class="usaha-field">

                    <label for="sejarah">
                        Sejarah &amp; Perjalanan Usaha
                    </label>

                    <textarea name="sejarah"
                              id="sejarah"
                              rows="6"
                              maxlength="2000"
                              placeholder="Masukkan sejarah dan perjalanan usaha...">{{ old('sejarah', $usaha?->sejarah) }}</textarea>

                    @if($usahaErrors->has('sejarah'))
                        <small class="profil-error">
                            {{ $usahaErrors->first('sejarah') }}
                        </small>
                    @endif

                </div>

                <!-- Visi -->
                <h3 class="usaha-section-title">
                    <i class="bi bi-lightbulb"></i>
                    Visi Perusahaan
                </h3>

                <div class="usaha-field">

                    <label for="visi">
                        Visi Usaha
                    </label>

                    <textarea name="visi"
                              id="visi"
                              rows="5"
                              maxlength="1000"
                              placeholder="Masukkan visi perusahaan...">{{ old('visi', $usaha?->visi) }}</textarea>

                    @if($usahaErrors->has('visi'))
                        <small class="profil-error">
                            {{ $usahaErrors->first('visi') }}
                        </small>
                    @endif

                </div>

                <!-- Kontak -->
                <h3 class="usaha-section-title">
                    <i class="bi bi-person-rolodex"></i>
                    Kontak Operasional &amp; Lokasi Workshop
                </h3>

                <div class="usaha-fields">

                    <div class="usaha-field">

                        <label for="no_telepon">
                            Nomor Telepon Kantor / CS
                        </label>

                        <div class="usaha-input-icon">

                            <i class="bi bi-telephone"></i>

                            <input type="tel"
                                   name="no_telepon"
                                   id="no_telepon"
                                   maxlength="16"
                                   value="{{ old('no_telepon', $usaha?->no_telepon) }}">

                        </div>

                        @if($usahaErrors->has('no_telepon'))
                            <small class="profil-error">
                                {{ $usahaErrors->first('no_telepon') }}
                            </small>
                        @endif

                    </div>

                    <div class="usaha-field">

                        <label for="email">
                            Email Pelayanan Umum
                        </label>

                        <div class="usaha-input-icon">

                            <i class="bi bi-envelope"></i>

                            <input type="email"
                                   name="email"
                                   id="email"
                                   maxlength="150"
                                   value="{{ old('email', $usaha?->email) }}">

                        </div>

                        @if($usahaErrors->has('email'))
                            <small class="profil-error">
                                {{ $usahaErrors->first('email') }}
                            </small>
                        @endif

                    </div>

                </div>

                <!-- Alamat -->
                <div class="usaha-field">

                    <label for="alamat">
                        Alamat Lengkap Workshop &amp; Kantor Pusat
                    </label>

                    <div class="usaha-input-icon">

                        <i class="bi bi-geo-alt"></i>

                        <textarea name="alamat"
                                  id="alamat"
                                  rows="3"
                                  maxlength="255">{{ old('alamat', $usaha?->alamat) }}</textarea>

                    </div>

                    @if($usahaErrors->has('alamat'))
                        <small class="profil-error">
                            {{ $usahaErrors->first('alamat') }}
                        </small>
                    @endif

                </div>

                <!-- Link Google Maps -->
                <div class="usaha-field">

                    <label for="link_maps">
                        Tautan Google Maps
                    </label>

                    <div class="usaha-input-icon">

                        <i class="bi bi-link-45deg"></i>

                        <input type="url"
                               name="link_maps"
                               id="link_maps"
                               maxlength="255"
                               value="{{ old('link_maps', $usaha?->link_maps) }}"
                               placeholder="https://maps.app.goo.gl/...">

                    </div>

                    @if($usahaErrors->has('link_maps'))
                        <small class="profil-error">
                            {{ $usahaErrors->first('link_maps') }}
                        </small>
                    @endif

                </div>

                <!-- Tampilan peta -->
                <div class="usaha-map">

                    @if($usaha?->alamat)

                        <iframe
                            src="https://maps.google.com/maps?q={{ rawurlencode($usaha->alamat) }}&output=embed"
                            loading="lazy"
                            title="Lokasi Workshop ALKA Tech">
                        </iframe>

                        <div class="usaha-map-footer">

                            <span>
                                <i class="bi bi-geo-alt"></i>
                                Lokasi Workshop ALKA Tech
                            </span>

                            <a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($usaha->alamat) }}"
                               target="_blank"
                               rel="noopener noreferrer">

                                Buka di Google Maps
                                <i class="bi bi-box-arrow-up-right"></i>

                            </a>

                        </div>

                    @else

                        <div class="usaha-map-empty">

                            <i class="bi bi-geo-alt"></i>
                            <p>Simpan alamat usaha untuk menampilkan lokasi.</p>

                        </div>

                    @endif

                </div>

            </div>

        </section>

    </div>

    <!-- Tombol penyimpanan di luar kedua kolom -->
    <div class="card usaha-save">

        <div class="usaha-update-info">

            <i class="bi bi-clock-history"></i>

            <div>
                @if($usaha?->updated_at)

                    Terakhir diperbarui oleh

                    <strong>
                        {{ $usaha->admin?->nama_admin ?? 'Admin' }}
                    </strong>

                    pada

                    {{ $usaha->updated_at->format('d/m/Y H:i') }}

                @else

                    Informasi usaha belum disimpan.

                @endif
            </div>

        </div>

        <div class="usaha-save-actions">

            <a href="{{ route('admin.profil.index', ['tab' => 'usaha']) }}"
               class="btn usaha-reset">

                Batal / Reset

            </a>

            <button type="submit"
                    class="btn btn-primary">

                <i class="bi bi-floppy"></i>
                Simpan Perubahan Informasi Usaha

            </button>

        </div>

    </div>

</form>

@endif

</div>

@endsection

@push('scripts')

<script>
    document.querySelectorAll('[data-toggle-password]')
        .forEach(button => {

            button.addEventListener('click', () => {

                const input = document.getElementById(
                    button.dataset.togglePassword
                );

                const show = input.type === 'password';

                input.type = show ? 'text' : 'password';

                button.querySelector('i').className =
                    show ? 'bi bi-eye-slash' : 'bi bi-eye';

                button.setAttribute(
                    'aria-label',
                    show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
                );

            });

        });
</script>

@endpush