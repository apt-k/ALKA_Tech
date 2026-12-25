@php
    $usahaErrors = $errors->getBag('usaha');

    $nilai = fn ($field, $default = '') =>
        old($field, $tambahan[$field] ?? $default);

    $utilisasi = max(0, min(
        100,
        (int) $nilai('utilisasi_mesin', 0)
    ));

    $latitude = $tambahan['latitude'] ?? null;
    $longitude = $tambahan['longitude'] ?? null;

    $lokasi = ($latitude !== null && $longitude !== null)
        ? $latitude . ',' . $longitude
        : ($usaha?->alamat ?? '');
@endphp

<form method="POST"
      action="{{ route('admin.profil.usaha.update') }}"
      enctype="multipart/form-data"
      class="usaha-form">

    @csrf
    @method('PATCH')

    @if($usahaErrors->any())

        <div class="alert alert-error">

            @foreach($usahaErrors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach

        </div>

    @endif

    <div class="usaha-grid">

        <!-- ===============================
             KOLOM KIRI
        ================================ -->
        <aside class="usaha-sidebar">

            <section class="usaha-card">

                <div class="usaha-card-header">

                    <h2>
                        <i class="bi bi-person-vcard"></i>
                        Identitas &amp; Visual Usaha
                    </h2>

                </div>

                <div class="usaha-card-body">

                    <!-- Logo perusahaan -->
                    <div class="usaha-label-row">

                        <strong>LOGO PERUSAHAAN</strong>

                        <small>Rasio 1.5 : 1</small>

                    </div>

                    <div class="usaha-logo">

                        <img src="{{ $logoUsaha }}"
                             id="preview-logo"
                             alt="Logo ALKA Tech">

                    </div>

                    <label for="logo" class="usaha-upload">

                        <i class="bi bi-file-earmark-arrow-up"></i>
                        Unggah Logo Baru

                    </label>

                    <input type="file"
                           name="logo"
                           id="logo"
                           class="usaha-file"
                           accept="image/jpeg,image/png,image/webp"
                           data-preview="preview-logo">

                    <small class="usaha-file-info"
                           id="logo-info"></small>

                    <div class="usaha-divider"></div>

                    <!-- Foto workshop -->
                    <div class="usaha-label-row">

                        <strong>
                            FASILITAS PABRIK &amp; WORKSHOP
                        </strong>

                        <small>Galeri Utama</small>

                    </div>

                    <div class="usaha-workshop">

                        <img src="{{ $fotoWorkshop ?? '' }}"
                             id="preview-workshop"
                             alt="Foto workshop"
                             @if(!$fotoWorkshop) hidden @endif>

                        <div id="workshop-placeholder"
                             class="usaha-placeholder"
                             @if($fotoWorkshop) hidden @endif>

                            <i class="bi bi-image"></i>
                            <span>Belum ada foto workshop</span>

                        </div>

                        <div class="usaha-workshop-caption"
                             id="workshop-caption"
                             @if(!$fotoWorkshop) hidden @endif>

                            <small>WORKSHOP ALKA TECH</small>

                            <p>
                                Fabrikasi Aluminium &amp; Kaca
                            </p>

                        </div>

                    </div>

                    <label for="foto_workshop"
                           class="usaha-upload">

                        <i class="bi bi-image"></i>
                        Unggah Foto Workshop / Galeri

                    </label>

                    <input type="file"
                           name="foto_workshop"
                           id="foto_workshop"
                           class="usaha-file"
                           accept="image/jpeg,image/png,image/webp"
                           data-preview="preview-workshop">

                    <small id="foto_workshop-info"
                           class="usaha-file-info"></small>

                    <!-- Legalitas perusahaan -->
                    <div class="usaha-legal">

                        <h4>SERTIFIKASI &amp; LEGALITAS RESMI</h4>

                        <div class="usaha-legal-item">

                            <i class="bi bi-patch-check"></i>

                            <input type="text"
                                   name="status_legalitas"
                                   maxlength="100"
                                   aria-label="Status badan usaha"
                                   value="{{ $nilai('status_legalitas') }}"
                                   placeholder="Status badan usaha">

                        </div>

                        <div class="usaha-legal-item">

                            <i class="bi bi-fingerprint"></i>

                            <span>NIB:</span>

                            <input type="text"
                                   name="nib"
                                   maxlength="50"
                                   aria-label="Nomor Induk Berusaha"
                                   value="{{ $nilai('nib') }}"
                                   placeholder="Nomor NIB">

                        </div>

                        <div class="usaha-legal-item">

                            <i class="bi bi-file-earmark-text"></i>

                            <input type="text"
                                   name="siup"
                                   maxlength="100"
                                   aria-label="SIUP atau izin usaha"
                                   value="{{ $nilai('siup') }}"
                                   placeholder="SIUP / Izin Usaha">

                        </div>

                    </div>

                </div>

            </section>

            <!-- Ringkasan kapasitas -->
            <section class="usaha-card">

                <div class="usaha-card-header">

                    <h2>
                        <i class="bi bi-gear-wide-connected"></i>
                        Ringkasan Kapasitas
                    </h2>

                </div>

                <div class="usaha-card-body usaha-summary">

                    <div class="usaha-summary-row">

                        <label for="tahun_berdiri">
                            Tahun Berdiri
                        </label>

                        <input type="number"
                               name="tahun_berdiri"
                               id="tahun_berdiri"
                               min="1800"
                               max="{{ now()->year }}"
                               value="{{ $nilai('tahun_berdiri') }}"
                               placeholder="Tahun">

                    </div>

                    <div class="usaha-summary-row">

                        <label for="legalitas_entitas">
                            Legalitas Entitas
                        </label>

                        <input type="text"
                               name="legalitas_entitas"
                               id="legalitas_entitas"
                               maxlength="150"
                               value="{{ $nilai('legalitas_entitas') }}"
                               placeholder="Nama badan usaha">

                    </div>

                    <div class="usaha-summary-row">

                        <label for="kapasitas_fabrikasi">
                            Kapasitas Fabrikasi
                        </label>

                        <textarea name="kapasitas_fabrikasi"
                                  id="kapasitas_fabrikasi"
                                  rows="2"
                                  maxlength="150"
                                  class="usaha-blue-text"
                                  placeholder="Kapasitas per bulan">{{ $nilai('kapasitas_fabrikasi') }}</textarea>

                    </div>

                    <div class="usaha-summary-row">

                        <label for="jadwal_fabrikasi">
                            Jadwal Fabrikasi
                        </label>

                        <textarea name="jadwal_fabrikasi"
                                  id="jadwal_fabrikasi"
                                  rows="2"
                                  maxlength="150"
                                  placeholder="Hari dan jam kerja">{{ $nilai('jadwal_fabrikasi') }}</textarea>

                    </div>

                    <div class="usaha-utilisasi">

                        <div class="usaha-utilisasi-head">

                            <label for="utilisasi_mesin">
                                Utilisasi Mesin Potong CNC
                            </label>

                            <div class="usaha-utilisasi-value">

                                <input type="number"
                                       name="utilisasi_mesin"
                                       id="utilisasi_mesin"
                                       min="0"
                                       max="100"
                                       value="{{ $nilai('utilisasi_mesin') }}"
                                       placeholder="0">

                                <span>% Kapasitas</span>

                            </div>

                        </div>

                        <div class="usaha-progress">

                            <div id="progress-utilisasi"
                                 style="width: {{ $utilisasi }}%">
                            </div>

                        </div>

                    </div>

                </div>

            </section>

        </aside>

        <!-- ===============================
             KOLOM KANAN
        ================================ -->
        <section class="usaha-card usaha-main-card">

            <div class="usaha-main-header">

                <div>

                    <h2>Formulir Profil Publik &amp; Legalitas Usaha</h2>

                    <p>
                        Data ini ditampilkan pada katalog publik,
                        dokumen penawaran harga (RAB), faktur resmi,
                        dan komunikasi pelanggan sesuai kebutuhan.
                    </p>

                </div>

                <div class="usaha-public-badge">
                    <i class="bi bi-globe"></i>
                    <span>Publik &amp; Terbuka</span>
                </div>

            </div>

            <div class="usaha-main-body">

                <!-- Nama usaha dan kategori -->
                <div class="usaha-fields">

                    <div class="usaha-field">

                        <label for="nama_usaha">
                            Nama Entitas Usaha Resmi <b>*</b>
                        </label>

                        <div class="usaha-input-right">

                            <input type="text"
                                   id="nama_usaha"
                                   name="nama_usaha"
                                   maxlength="100"
                                   value="{{ old('nama_usaha', $usaha?->nama_usaha) }}"
                                   required>

                            <i class="bi bi-building"></i>

                        </div>

                        <small class="usaha-help">
                            Nama resmi perusahaan.
                        </small>

                    </div>

                    <div class="usaha-field">

                        <label for="kategori_usaha">
                            Kategori / Spesialisasi Industri
                        </label>

                        <div class="usaha-input-right">

                            <input type="text"
                                   id="kategori_usaha"
                                   name="kategori_usaha"
                                   maxlength="150"
                                   value="{{ $nilai('kategori_usaha') }}">

                            <i class="bi bi-tools"></i>

                        </div>

                        <small class="usaha-help">
                            Klasifikasi jasa dan material
                            konstruksi utama.
                        </small>

                    </div>

                </div>

                <!-- Deskripsi usaha -->
                <div class="usaha-field">

                    <div class="usaha-field-head">

                        <label for="deskripsi">
                            Deskripsi / Profil Singkat Usaha
                        </label>

                        <small>
                            <span data-counter="deskripsi">0</span>
                            Karakter
                        </small>

                    </div>

                    <textarea id="deskripsi"
                              name="deskripsi"
                              rows="4"
                              maxlength="2000"
                              data-count>{{ $nilai('deskripsi') }}</textarea>

                    <small class="usaha-help">
                        Ditampilkan pada ringkasan company profile.
                    </small>

                </div>

                <!-- Sejarah perusahaan -->
                <div class="usaha-field">

                    <div class="usaha-field-head">

                        <label for="sejarah">
                            Sejarah &amp; Perjalanan Usaha
                        </label>

                        <small>
                            <span data-counter="sejarah">0</span>
                            Karakter
                        </small>

                    </div>

                    <textarea id="sejarah"
                              name="sejarah"
                              maxlength="2000"
                              rows="5"
                              data-count>{{ old('sejarah', $usaha?->sejarah) }}</textarea>

                </div>

                <!-- Visi dan misi -->
                <h3 class="usaha-section-title">

                    <i class="bi bi-lightbulb"></i>
                    Visi &amp; Misi Korporat

                </h3>

                <div class="usaha-field">

                    <label for="visi">Visi Perusahaan</label>

                    <textarea id="visi"
                              name="visi"
                              maxlength="1000"
                              rows="4">{{ old('visi', $usaha?->visi) }}</textarea>

                </div>

                <div class="usaha-field">

                    <label for="misi">
                        Misi Perusahaan (Butir Poin)
                    </label>

                    <textarea id="misi"
                              name="misi"
                              maxlength="2000"
                              rows="6"
                              placeholder="1. ...&#10;2. ...&#10;3. ...">{{ $nilai('misi') }}</textarea>

                </div>

                <!-- Kontak operasional -->
                <h3 class="usaha-section-title">

                    <i class="bi bi-person-rolodex"></i>
                    Kontak Operasional &amp; Koordinat Workshop

                </h3>

                <div class="usaha-fields">

                    <div class="usaha-field">

                        <label for="no_telepon">
                            Nomor Telepon Kantor / CS
                        </label>

                        <div class="usaha-input-left">

                            <i class="bi bi-telephone"></i>

                            <input type="tel"
                                   id="no_telepon"
                                   name="no_telepon"
                                   maxlength="16"
                                   value="{{ old('no_telepon', $usaha?->no_telepon) }}">

                        </div>

                    </div>

                    <div class="usaha-field">

                        <label for="whatsapp">
                            WhatsApp Layanan Proyek
                            (CS Fast-Response)
                        </label>

                        <div class="usaha-input-left">

                            <i class="bi bi-whatsapp usaha-green"></i>

                            <input type="tel"
                                   id="whatsapp"
                                   name="whatsapp"
                                   maxlength="16"
                                   value="{{ $nilai('whatsapp') }}">

                        </div>

                    </div>

                    <div class="usaha-field">

                        <label for="email">
                            Email Pelayanan Umum
                        </label>

                        <div class="usaha-input-left">

                            <i class="bi bi-envelope"></i>

                            <input type="email"
                                   id="email"
                                   name="email"
                                   maxlength="150"
                                   value="{{ old('email', $usaha?->email) }}">

                        </div>

                    </div>

                    <div class="usaha-field">

                        <label for="email_proyek">
                            Email Divisi Tender &amp; Proyek
                        </label>

                        <div class="usaha-input-left">

                            <i class="bi bi-briefcase"></i>

                            <input type="email"
                                   id="email_proyek"
                                   name="email_proyek"
                                   maxlength="150"
                                   value="{{ $nilai('email_proyek') }}">

                        </div>

                    </div>

                </div>

                <!-- Alamat dan koordinat -->
                <div class="usaha-location-grid">

                    <div class="usaha-field">

                        <label for="alamat">
                            Alamat Lengkap Workshop &amp; Kantor Pusat
                        </label>

                        <div class="usaha-input-left">

                            <i class="bi bi-geo-alt"></i>

                            <textarea id="alamat"
                                      name="alamat"
                                      maxlength="255"
                                      rows="3">{{ old('alamat', $usaha?->alamat) }}</textarea>

                        </div>

                    </div>

                    <div class="usaha-field">

                        <label>
                            Titik Koordinat (Latitude, Longitude)
                        </label>

                        <div class="usaha-coordinate">

                            <i class="bi bi-crosshair"></i>

                            <input type="number"
                                   name="latitude"
                                   min="-90"
                                   max="90"
                                   step="any"
                                   aria-label="Latitude"
                                   value="{{ $nilai('latitude') }}"
                                   placeholder="Latitude">

                            <input type="number"
                                   name="longitude"
                                   min="-180"
                                   max="180"
                                   step="any"
                                   aria-label="Longitude"
                                   value="{{ $nilai('longitude') }}"
                                   placeholder="Longitude">

                        </div>

                        <small class="usaha-help">
                            Titik lokasi workshop perusahaan.
                        </small>

                    </div>

                </div>

                <!-- Link Google Maps -->
                <div class="usaha-field">

                    <label for="link_maps">
                        Tautan Google Maps
                    </label>

                    <div class="usaha-input-left">

                        <i class="bi bi-link-45deg"></i>

                        <input type="url"
                               name="link_maps"
                               id="link_maps"
                               maxlength="255"
                               value="{{ old('link_maps', $usaha?->link_maps) }}"
                               placeholder="https://maps.app.goo.gl/...">

                    </div>

                </div>

                <!-- Preview lokasi workshop -->
                <div class="usaha-map">

                    @if($lokasi)

                        <iframe
                            src="https://maps.google.com/maps?q={{ rawurlencode($lokasi) }}&output=embed"
                            loading="lazy"
                            title="Lokasi Workshop ALKA Tech">
                        </iframe>

                        <div class="usaha-map-footer">

                            <span>

                                <i class="bi bi-geo-alt"></i>

                                Pabrik &amp; Workshop
                                {{ $usaha?->nama_usaha ?? 'ALKA TECH' }}

                            </span>

                            <a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($lokasi) }}"
                               target="_blank"
                               rel="noopener noreferrer">

                                Buka di Google Maps
                                <i class="bi bi-box-arrow-up-right"></i>

                            </a>

                        </div>

                    @else

                        <div class="usaha-map-empty">

                            <i class="bi bi-geo-alt"></i>

                            <span>
                                Simpan alamat atau koordinat
                                untuk menampilkan peta.
                            </span>

                        </div>

                    @endif

                </div>

            </div>

        </section>

    </div>

    <!-- ===============================
         FOOTER SIMPAN PERUBAHAN
    ================================ -->
    <div class="usaha-save">

        <div class="usaha-save-info">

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

        <div class="usaha-save-buttons">

            <a href="{{ route('admin.profil.index', ['tab' => 'usaha']) }}"
               class="usaha-reset">

                Batal / Reset

            </a>

            <button type="submit" class="usaha-submit">

                <i class="bi bi-floppy"></i>

                Simpan Perubahan Informasi Usaha

            </button>

        </div>

    </div>

</form>

@push('scripts')

<script>

    // Preview logo dan workshop sebelum disimpan
    document.querySelectorAll('[data-preview]')
        .forEach(input => {

            let previewUrl = null;

            input.addEventListener('change', () => {

                const file = input.files[0];

                if (!file) return;

                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                }

                previewUrl = URL.createObjectURL(file);

                const preview = document.getElementById(
                    input.dataset.preview
                );

                preview.src = previewUrl;
                preview.hidden = false;

                const info = document.getElementById(
                    input.id + '-info'
                );

                if (info) {
                    info.textContent = file.name;
                }

                if (input.id === 'foto_workshop') {

                    document.getElementById(
                        'workshop-placeholder'
                    ).hidden = true;

                    document.getElementById(
                        'workshop-caption'
                    ).hidden = false;

                }

            });

        });

    // Penghitung karakter
    document.querySelectorAll('[data-count]')
        .forEach(input => {

            const counter = document.querySelector(
                '[data-counter="' + input.id + '"]'
            );

            const update = () => {
                counter.textContent = input.value.length;
            };

            input.addEventListener('input', update);

            update();

        });

    // Progress bar utilisasi mesin
    const inputUtilisasi = document.getElementById(
        'utilisasi_mesin'
    );

    if (inputUtilisasi) {

        inputUtilisasi.addEventListener('input', () => {

            const persen = Math.min(
                100,
                Math.max(0, Number(inputUtilisasi.value) || 0)
            );

            document.getElementById(
                'progress-utilisasi'
            ).style.width = persen + '%';

        });

    }

</script>

@endpush