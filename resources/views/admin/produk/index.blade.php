@extends('layouts.admin')
@section('title', 'Pengelolaan Katalog')

@section('content')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div class="page-head">
    <div>
        <div class="crumbs">Admin &rsaquo; Pengelolaan Katalog
            @if ($mode === 'create') &rsaquo; <b>Tambah Produk</b>
            @elseif ($mode === 'edit') &rsaquo; <b>Edit Produk</b>
            @endif
        </div>
        <h1>Pengelolaan Katalog Produk</h1>
        <p class="sub">Kelola data spesifikasi dan harga item aluminium atau kaca terdaftar.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <span class="chip"><i class="bi bi-box-seam"></i> {{ $totalProduk }} Produk</span>
        @if ($mode !== 'create')
            <a href="{{ route('admin.produk.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Item Baru</a>
        @endif
    </div>
</div>

<div class="split {{ $mode === 'list' ? 'full' : '' }}">
    <div>
        <form method="GET" action="{{ route('admin.produk.index') }}" class="card filters">
            <label class="search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk...">
            </label>
            <select name="kategori" class="select" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id_kategori }}" @selected(request('kategori') == $k->id_kategori)>{{ $k->nama_kategori }}</option>
                @endforeach
            </select>
            <button class="btn btn-ghost" type="submit"><i class="bi bi-funnel"></i></button>
        </form>

        <section class="card">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>Gambar</th><th>Detail Produk</th><th>Harga Acuan</th><th style="text-align:right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $p)
                            @php
                                $meta = collect([$p->ukuran, $p->bahan, $p->model, $p->warna])->filter()->implode(' • ');
                            @endphp
                            <tr class="{{ $mode === 'edit' && $produk->id_produk === $p->id_produk ? 'selected' : '' }}">
                                <td>
                                    @if ($p->foto_url)
                                        <img class="thumb" src="{{ $p->foto_url }}" alt="{{ $p->nama_produk }}">
                                    @else
                                        <div class="thumb"><i class="bi bi-image"></i></div>
                                    @endif
                                </td>
                                <td>
                                    <div class="pname">
                                        {{ $p->nama_produk }}
                                        @if ($mode === 'edit' && $produk->id_produk === $p->id_produk)
                                            <span class="badge b-info">SEDANG DIEDIT</span>
                                        @endif
                                    </div>
                                    <div class="pmeta"><span class="badge b-gray">{{ $p->kategori->nama_kategori ?? '-' }}</span></div>
                                    @if ($meta)<div class="pmeta">{{ $meta }}</div>@endif
                                </td>
                                <td class="price">{{ $rp($p->harga) }}</td>
                                <td>
                                    <div class="acts" style="justify-content:flex-end">
                                        <a href="{{ route('admin.produk.edit', ['produk' => $p] + request()->only('q', 'kategori', 'page')) }}" class="icon-btn edit" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('admin.produk.destroy', $p) }}"
                                              onsubmit="return confirm('Hapus produk {{ addslashes($p->nama_produk) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="icon-btn del" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:#6b7280;padding:40px">Belum ada produk yang sesuai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="tbl-foot">
                <span>Menampilkan {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} produk</span>
                @include('admin.partials.pagination', ['paginator' => $daftar])
            </div>
        </section>

        <div class="info-strip">
            <i class="bi bi-info-circle"></i>
            <div><strong>Integrasi Standar Fabrikasi</strong><br>Harga dan spesifikasi akan otomatis direfleksikan pada modul kalkulasi penawaran konsumen.</div>
        </div>
    </div>

    @if ($mode !== 'list')
        <aside class="card panel">
            @include('admin.produk._form')
        </aside>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const drop = document.getElementById('drop');
    if (drop) {
        const input = document.getElementById('foto');
        const preview = document.getElementById('preview');
        const placeholder = document.getElementById('dropPlaceholder');
        const hapus = document.getElementById('hapusFoto');

        const tampilkan = (file) => {
            if (!file) return;
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
            placeholder.style.display = 'none';
            hapus.value = '0';
        };

        input.addEventListener('change', () => tampilkan(input.files[0]));
        ['dragenter', 'dragover'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('over'); }));
        ['dragleave', 'drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('over'); }));
        drop.addEventListener('drop', ev => { input.files = ev.dataTransfer.files; tampilkan(input.files[0]); });

        const btnHapus = document.getElementById('btnHapusFoto');
        if (btnHapus) {
            btnHapus.addEventListener('click', () => {
                hapus.value = '1';
                input.value = '';
                preview.style.display = 'none';
                placeholder.style.display = 'block';
                btnHapus.style.display = 'none';
            });
        }
    }
</script>
@endpush