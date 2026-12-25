@extends('layouts.admin')

@section('title', 'Profil Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-profil.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-usaha.css') }}">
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

<div class="profil-page {{ $tab === 'usaha' ? 'profil-usaha-page' : '' }}">

    <!-- Judul Halaman -->
    <div class="page-head">
        <div>
            <div class="crumbs">
                PENGATURAN SISTEM
                <i class="bi bi-chevron-right"></i>
                <b>PROFIL &amp; USAHA</b>
            </div>

            <h1>Profil Admin &amp; Informasi Usaha</h1>

            <p class="sub">
                Kelola data kredensial autentikasi akun administrator
                serta profil publik, legalitas, dan kontak
                operasional ALKA.TECH.
            </p>
        </div>
    </div>

    <!-- Navigasi Tab -->
    <nav class="profil-tabs">

        <a href="{{ route('admin.profil.index') }}"
           class="{{ $tab === 'akun' ? 'on' : '' }}">

            <i class="bi bi-person-gear"></i>
            Pengaturan Akun Admin (Kredensial)

        </a>

        <a href="{{ route('admin.profil.index', ['tab' => 'usaha']) }}"
           class="{{ $tab === 'usaha' ? 'on' : '' }}">

            <i class="bi bi-building"></i>
            Informasi Tentang Usaha (Profil Publik)

            @if($tab === 'usaha')
                <span class="usaha-active-label">AKTIF</span>
            @endif

        </a>

        @if($tab === 'usaha')

            <div class="usaha-sync">

                <i class="bi bi-clock"></i>

                <span>
                    Sinkronisasi Terakhir:
                    {{ $usaha?->updated_at?->format('d/m/Y H:i') ?? 'Belum disimpan' }}
                </span>

            </div>

        @endif

    </nav>

    @if($tab === 'akun')

    <!-- ====================================
         TAB PENGATURAN AKUN ADMIN
    ===================================== -->

    <div class="profil-grid">

        <!-- Identitas Administrator -->
        <aside class="card profil-card">

            <div class="profil-card-title">

                <h2>Identitas Administrator</h2>

                <span class="badge b-ok">
                    Akun Aktif
                </span>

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

                <strong>
                    {{ $admin->username }}
                </strong>

                <div class="profil-separator"></div>

                <p class="profil-muted">
                    Nomor Telepon
                </p>

                <strong>
                    {{ $admin->no_hp ?? '-' }}
                </strong>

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

            <!-- ====================================
                 DATA KREDENSIAL ADMINISTRATOR
            ===================================== -->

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

                        <!-- Nama Lengkap Admin -->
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

                        <!-- Username -->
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

                        <!-- Nomor Telepon -->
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

                    <!-- Tombol Perubahan Akun -->
                    <div class="profil-actions">

                        <a href="{{ route('admin.profil.index') }}"
                           class="btn btn-white">

                            Atur Ulang

                        </a>

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-floppy"></i>
                            Simpan Perubahan Akun

                        </button>

                    </div>

                </form>

            </section>

            <!-- ====================================
                 PERUBAHAN KATA SANDI ADMIN
            ===================================== -->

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
                            [
                                'current_password',
                                'Kata Sandi Saat Ini',
                                'current-password'
                            ],
                            [
                                'password',
                                'Kata Sandi Baru',
                                'new-password'
                            ],
                            [
                                'password_confirmation',
                                'Konfirmasi Kata Sandi Baru',
                                'new-password'
                            ]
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

                    <!-- Informasi Keamanan Kata Sandi -->
                    <div class="profil-note">

                        <i class="bi bi-shield-check"></i>

                        <div>

                            <strong>
                                Kriteria Keamanan Kata Sandi
                            </strong>

                            <p>
                                Minimal 8 karakter dengan kombinasi
                                huruf besar, huruf kecil, angka,
                                dan simbol.
                            </p>

                        </div>

                    </div>

                    <!-- Tombol Perubahan Kata Sandi -->
                    <div class="profil-actions">

                        <button type="reset"
                                class="btn btn-white">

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

        <!-- ====================================
             TAB INFORMASI TENTANG USAHA
        ===================================== -->

        @include('admin.profil.usaha')

    @endif

</div>

@endsection

@push('scripts')

<script>

    // Menampilkan dan menyembunyikan kata sandi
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
                    show
                        ? 'Sembunyikan kata sandi'
                        : 'Tampilkan kata sandi'
                );

            });

        });

</script>

@endpush