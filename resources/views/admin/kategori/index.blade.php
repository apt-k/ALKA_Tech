<div class="split {{ $mode === 'list' ? 'full' : '' }}">

    <div>

        {{-- Pencarian kategori --}}
        <form method="GET"
              action="{{ route('admin.kategori.index') }}"
              class="card filters">

            <label class="search">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari nama kategori...">

            </label>

            <button class="btn btn-ghost" type="submit">

                <i class="bi bi-funnel"></i>

            </button>

        </form>

        {{-- Tabel kategori --}}
        <section class="card">

            <div class="tbl-wrap">

                <table class="tbl">

                    <thead>

                        <tr>

                            <th style="width:70px">
                                No
                            </th>

                            <th>
                                Nama Kategori
                            </th>

                            <th>
                                Jumlah Produk
                            </th>

                            <th style="text-align:right">
                                Aksi
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($daftar as $k)

                            @php
                                $sedangEdit = $mode === 'edit'
                                    && $item->id_kategori === $k->id_kategori;
                            @endphp

                            <tr class="{{ $sedangEdit ? 'selected' : '' }}">

                                <td>

                                    {{ $daftar->firstItem() + $loop->index }}

                                </td>

                                <td>

                                    <div class="pname">

                                        {{ $k->nama_kategori }}

                                        @if ($sedangEdit)

                                            <span class="badge b-info">
                                                SEDANG DIEDIT
                                            </span>

                                        @endif

                                    </div>

                                </td>

                                <td>

                                    <span class="badge {{ $k->produk_count > 0 ? 'b-ok' : 'b-gray' }}">

                                        {{ $k->produk_count }} produk

                                    </span>

                                </td>

                                <td>

                                    <div class="acts"
                                         style="justify-content:flex-end">

                                        {{-- Edit kategori --}}
                                        <a href="{{ route('admin.kategori.edit', ['kategori' => $k] + request()->only('q', 'page')) }}"
                                           class="icon-btn edit"
                                           title="Edit">

                                            <i class="bi bi-pencil"></i>

                                        </a>

                                        {{-- Hapus kategori --}}
                                        @if ($k->produk_count > 0)

                                            <span class="icon-btn"
                                                  style="opacity:.35;cursor:not-allowed"
                                                  title="Tidak bisa dihapus: masih dipakai {{ $k->produk_count }} produk">

                                                <i class="bi bi-trash"></i>

                                            </span>

                                        @else

                                            <form method="POST"
                                                  action="{{ route('admin.kategori.destroy', $k) }}"
                                                  onsubmit="return confirm('Hapus kategori {{ addslashes($k->nama_kategori) }}?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="icon-btn del"
                                                        title="Hapus">

                                                    <i class="bi bi-trash"></i>

                                                </button>

                                            </form>

                                        @endif

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="4"
                                    style="text-align:center;color:#6b7280;padding:40px">

                                    Belum ada kategori yang sesuai.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination kategori --}}
            <div class="tbl-foot">

                <span>

                    Menampilkan

                    {{ $daftar->firstItem() ?? 0 }}-{{ $daftar->lastItem() ?? 0 }}

                    dari {{ $daftar->total() }} kategori

                </span>

                @if ($daftar->hasPages())

                    <div class="pager">

                        @if ($daftar->onFirstPage())

                            <span class="off">
                                &lsaquo; Sebelumnya
                            </span>

                        @else

                            <a href="{{ $daftar->previousPageUrl() }}">

                                &lsaquo; Sebelumnya

                            </a>

                        @endif

                        @foreach ($daftar->getUrlRange(1, $daftar->lastPage()) as $page => $url)

                            <a href="{{ $url }}"
                               class="{{ $page == $daftar->currentPage() ? 'on' : '' }}">

                                {{ $page }}

                            </a>

                        @endforeach

                        @if ($daftar->hasMorePages())

                            <a href="{{ $daftar->nextPageUrl() }}">

                                Berikutnya &rsaquo;

                            </a>

                        @else

                            <span class="off">

                                Berikutnya &rsaquo;

                            </span>

                        @endif

                    </div>

                @endif

            </div>

        </section>

        {{-- Informasi aturan penghapusan --}}
        <div class="info-strip">

            <i class="bi bi-info-circle"></i>

            <div>

                <strong>Aturan penghapusan</strong>

                <br>

                Kategori yang masih dipakai produk tidak dapat
                dihapus. Pindahkan atau hapus produknya
                terlebih dahulu.

            </div>

        </div>

    </div>

    {{-- Form tambah dan edit kategori --}}
    @if ($mode !== 'list')

        @php
            $edit = $mode === 'edit';
        @endphp

        <aside class="card panel">

            <div class="panel-head">

                <span class="panel-ico">

                    <i class="bi {{ $edit ? 'bi-pencil-square' : 'bi-plus-square' }}"></i>

                </span>

                <div>

                    <h2>

                        {{ $edit ? 'Edit Kategori' : 'Tambah Kategori Baru' }}

                    </h2>

                    <p>

                        {{ $edit ? 'Ubah nama kategori produk' : 'Daftarkan kelompok produk baru' }}

                    </p>

                </div>

                <span class="chip">

                    {{ $edit ? 'ID: ' . $item->id_kategori : 'Draft Baru' }}

                </span>

            </div>

            <form method="POST"
                  class="panel-body"
                  action="{{ $edit ? route('admin.kategori.update', $item) : route('admin.kategori.store') }}">

                @csrf

                @if ($edit)

                    @method('PUT')

                @endif

                <div class="field">

                    <label for="nama_kategori">

                        Nama Kategori <b>*</b>

                    </label>

                    <input id="nama_kategori"
                           name="nama_kategori"
                           maxlength="100"
                           autofocus
                           required
                           value="{{ old('nama_kategori', $item?->nama_kategori) }}"
                           placeholder="contoh: Lemari Pakaian">

                    @error('nama_kategori')

                        <div style="color:#b91c1c;font-size:12px;margin-top:6px">

                            {{ $message }}

                        </div>

                    @enderror

                </div>

                @if ($edit)

                    <div class="updated">

                        <i class="bi bi-box-seam"></i>

                        <span>

                            Dipakai oleh {{ $item->produk()->count() }} produk.

                            Terakhir diperbarui:

                            {{ $item->updated_at?->format('d/m/Y H:i') ?? '-' }}

                        </span>

                    </div>

                @endif

                <div class="panel-foot">

                    <a href="{{ route('admin.kategori.index') }}"
                       class="btn btn-ghost">

                        Batal

                    </a>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-save"></i>

                        {{ $edit ? 'Simpan Perubahan' : 'Simpan Kategori' }}

                    </button>

                </div>

            </form>

        </aside>

    @endif

</div>