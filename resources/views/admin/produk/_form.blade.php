@php
    $edit = $mode === 'edit';
    $v = fn ($k) => old($k, $produk?->{$k});
@endphp

<div class="panel-head">
    <span class="panel-ico"><i class="bi {{ $edit ? 'bi-pencil-square' : 'bi-plus-square' }}"></i></span>
    <div>
        <h2>{{ $edit ? 'Edit Produk' : 'Tambah Produk Baru' }}</h2>
        <p>{{ $edit ? 'Formulir pembaruan data spesifikasi teknis katalog' : 'Registrasi item aluminium & kaca ke katalog resmi' }}</p>
    </div>
    <span class="chip">{{ $edit ? 'ID: ' . $produk->id_produk : 'Draft Baru' }}</span>
</div>

<form method="POST" enctype="multipart/form-data" class="panel-body"
      action="{{ $edit ? route('admin.produk.update', $produk) : route('admin.produk.store') }}">
    @csrf
    @if ($edit) @method('PUT') @endif
    <input type="hidden" name="hapus_foto" id="hapusFoto" value="0">

    @if ($errors->any())
        <div class="alert alert-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="label">Foto Produk Aluminium / Kaca</div>
    <label class="drop" id="drop" for="foto">
        <img id="preview" src="{{ $edit && $produk->foto_url ? $produk->foto_url : '' }}" alt=""
             style="{{ $edit && $produk->foto_url ? '' : 'display:none' }}">
        <div id="dropPlaceholder" style="{{ $edit && $produk->foto_url ? 'display:none' : '' }}">
            <i class="bi bi-cloud-arrow-up"></i>
            <p>Klik untuk memilih gambar<br>atau tarik file langsung ke sini</p>
        </div>
        <small>Format JPG, PNG, WEBP (rekomendasi 1200×800px, maks. 5MB)</small>
        <input type="file" id="foto" name="foto" accept="image/png,image/jpeg,image/webp">
    </label>
    @if ($edit && $produk->foto)
        <div style="margin:-8px 0 16px">
            <button type="button" id="btnHapusFoto" class="btn btn-white" style="color:#b91c1c;padding:6px 12px;font-size:12px">
                <i class="bi bi-trash"></i> Hapus Foto
            </button>
        </div>
    @endif

    <div class="field">
        <label for="nama_produk">Nama Produk <b>*</b></label>
        <input id="nama_produk" name="nama_produk" maxlength="150" value="{{ $v('nama_produk') }}"
               placeholder="contoh: Pintu Lipat Aluminium 4 Daun Alexindo" required>
    </div>

    <div class="row2">
        <div class="field">
            <label for="id_kategori">Kategori <b>*</b></label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">Pilih kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id_kategori }}" @selected($v('id_kategori') == $k->id_kategori)>{{ $k->nama_kategori }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="bahan">Bahan / Merk Profil</label>
            <input id="bahan" name="bahan" maxlength="100" value="{{ $v('bahan') }}" placeholder="Alexindo Profil">
        </div>
    </div>

    <div class="row2">
        <div class="field">
            <label for="harga">Harga Standar (Rp) <b>*</b></label>
            <input id="harga" name="harga" type="number" min="0" step="1" value="{{ $v('harga') !== null ? (int) $v('harga') : '' }}" placeholder="0" required>
        </div>
        <div class="field">
            <label for="ukuran">Ukuran</label>
            <input id="ukuran" name="ukuran" maxlength="100" value="{{ $v('ukuran') }}" placeholder="L 3200 x T 2400 mm">
        </div>
    </div>

    <div class="row2">
        <div class="field">
            <label for="model">Model</label>
            <input id="model" name="model" maxlength="100" value="{{ $v('model') }}" placeholder="Lipat 4 daun">
        </div>
        <div class="field">
            <label for="warna">Warna</label>
            <input id="warna" name="warna" maxlength="100" value="{{ $v('warna') }}" placeholder="Hitam / Putih Arctic">
        </div>
    </div>

    <div class="field">
        <label for="deskripsi">Spesifikasi Teknis &amp; Keterangan</label>
        <textarea id="deskripsi" name="deskripsi" placeholder="Contoh:&#10;- Profil Alexindo kusen 4 inch (tebal 1.3mm)&#10;- Finishing: Powder Coating Sand Black">{{ $v('deskripsi') }}</textarea>
    </div>

    @if ($edit)
        <div class="updated">
            <i class="bi bi-clock-history"></i>
            <span>Terakhir diperbarui: {{ $produk->updated_at?->format('d/m/Y H:i') ?? '-' }}</span>
        </div>
    @endif

    <div class="panel-foot">
        <a href="{{ route('admin.produk.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save"></i> {{ $edit ? 'Simpan Perubahan' : 'Simpan Produk' }}
        </button>
    </div>
</form>