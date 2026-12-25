@extends('layouts.admin')
@section('title', 'Data Pelanggan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-pelanggan.css') }}">
@endpush

@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">Admin &rsaquo; <b>Data Pelanggan</b></div>
        <h1>Data Pelanggan</h1>
        <p class="sub">Kelola data pelanggan ALKA.TECH.</p>
    </div>
    <span class="chip">
        <i class="bi bi-circle-fill" style="font-size:7px;color:var(--blue)"></i>
        Total: {{ number_format($total, 0, ',', '.') }} Pelanggan
    </span>
</div>

{{-- Toolbar Pencarian, Filter Status & Ekspor CSV --}}
<form method="GET" action="{{ route('admin.pelanggan.index') }}" class="card pl-toolbar" id="filterForm">
    <label class="search">
        <i class="bi bi-search"></i>
        <input
            type="text"
            name="q"
            value="{{ $kata_kunci }}"
            placeholder="Cari nama atau email pelanggan..."
        >
    </label>

    <select name="status" class="select" onchange="document.getElementById('filterForm').submit()">
        <option value="">Semua Status</option>
        <option value="Aktif" @selected($status_akun === 'Aktif')>Aktif</option>
        <option value="Nonaktif" @selected($status_akun === 'Nonaktif')>Nonaktif</option>
    </select>

    <button type="submit" class="btn btn-primary">
        <i class="bi bi-search"></i> Cari
    </button>

    <a href="{{ route('admin.pelanggan.ekspor', request()->only(['q', 'status'])) }}" class="btn pl-export">
        <i class="bi bi-download"></i> Ekspor CSV
    </a>
</form>

{{-- Tabel Data Pelanggan --}}
<section class="card">
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:64px">No.</th>
                    <th>Nama Pelanggan</th>
                    <th>Email</th>
                    <th>Nomor Telepon</th>
                    <th>Tanggal Bergabung</th>
                    <th>Status Akun</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pelanggan as $item)
                    @php
                        $isAktif = ($item->status_akun ?? 'Aktif') === 'Aktif';
                        $targetStatus = $isAktif ? 'Nonaktif' : 'Aktif';
                    @endphp
                    <tr>
                        <td>{{ $pelanggan->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="cust">
                                <span class="pl-avatar">{{ $item->inisialNama() }}</span>
                                <div>
                                    <span class="pl-name">{{ $item->nama_customer }}</span>
                                    <span class="pl-code">{{ $item->kodePelanggan() }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $item->email }}</td>
                        <td class="pl-phone">{{ $item->no_hp ?: '-' }}</td>
                        <td class="pl-date">
                            {{ $item->created_at ? $item->created_at->copy()->locale('id')->translatedFormat('d M Y') : '-' }}
                        </td>
                        <td>
                            <span class="pl-badge {{ $isAktif ? 'pl-badge-aktif' : 'pl-badge-nonaktif' }}">
                                {{ $item->status_akun ?? 'Aktif' }}
                            </span>
                        </td>
                        <td style="text-align:right">
                            <div class="pl-acts">
                                <a href="{{ route('admin.pelanggan.show', $item->id_customer) }}" class="pl-btn-detail">
                                    <i class="bi bi-eye"></i> Detail
                                </a>

                                {{-- Tombol Nonaktifkan / Aktifkan --}}
                                <button
                                    type="button"
                                    class="pl-icon-btn {{ $isAktif ? 'nonaktifkan' : 'aktifkan' }}"
                                    title="{{ $isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                    onclick="bukaModalStatus(
                                        '{{ route('admin.pelanggan.status', $item->id_customer) }}',
                                        '{{ addslashes($item->nama_customer) }}',
                                        '{{ $targetStatus }}'
                                    )"
                                >
                                    <i class="bi {{ $isAktif ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                </button>

                                {{-- Tombol Hapus --}}
                                <button
                                    type="button"
                                    class="pl-icon-btn hapus"
                                    title="Hapus Data Pelanggan"
                                    onclick="bukaModalHapus(
                                        '{{ route('admin.pelanggan.destroy', $item->id_customer) }}',
                                        '{{ addslashes($item->nama_customer) }}',
                                        {{ (int) $item->pesanan_count }}
                                    )"
                                >
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="pl-empty">
                                <i class="bi bi-people"></i>
                                <strong>{{ $pesan_error ?? 'data tidak ditemukan' }}</strong>
                                <span>
                                    @if ($kata_kunci !== '' || $status_akun !== null)
                                        Coba ubah kata kunci pencarian atau filter status akun.
                                    @else
                                        Belum ada pelanggan yang terdaftar di sistem.
                                    @endif
                                </span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="tbl-foot">
        <span>
            Menampilkan <b>{{ $pelanggan->firstItem() ?? 0 }}–{{ $pelanggan->lastItem() ?? 0 }}</b>
            dari <b>{{ number_format($pelanggan->total(), 0, ',', '.') }}</b> pelanggan
        </span>
        @include('admin.partials.pagination', ['paginator' => $pelanggan])
    </div>
</section>

{{-- Modal Konfirmasi Nonaktifkan / Aktifkan / Hapus (SRS 5.2.1.b) --}}
<div class="pl-modal-backdrop" id="modalKonfirmasi" role="dialog" aria-modal="true" aria-labelledby="modalJudul">
    <div class="pl-modal">
        <div class="pl-modal-body">
            <div class="pl-modal-ico warn" id="modalIkon">
                <i class="bi bi-exclamation-triangle" id="modalIkonGlyph"></i>
            </div>
            <h3 id="modalJudul">Konfirmasi</h3>
            <p id="modalPesan"></p>
        </div>
        <div class="pl-modal-foot">
            <button type="button" class="btn btn-white" onclick="tutupModal()">Batal</button>
            <form id="modalForm" method="POST" action="">
                @csrf
                <input type="hidden" name="_method" id="modalMethod" value="POST">
                <input type="hidden" name="status_akun" id="modalStatusInput" value="">
                <button type="submit" class="btn btn-primary" id="modalBtnYa">Ya</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const modal = document.getElementById('modalKonfirmasi');
const modalForm = document.getElementById('modalForm');
const modalMethod = document.getElementById('modalMethod');
const modalStatusInput = document.getElementById('modalStatusInput');
const modalJudul = document.getElementById('modalJudul');
const modalPesan = document.getElementById('modalPesan');
const modalIkon = document.getElementById('modalIkon');
const modalIkonGlyph = document.getElementById('modalIkonGlyph');
const modalBtnYa = document.getElementById('modalBtnYa');

function bukaModalStatus(actionUrl, nama, targetStatus) {
    modalForm.action = actionUrl;
    modalMethod.value = 'PATCH';
    modalStatusInput.value = targetStatus;

    if (targetStatus === 'Nonaktif') {
        modalIkon.className = 'pl-modal-ico warn';
        modalIkonGlyph.className = 'bi bi-pause-circle';
        modalJudul.textContent = 'Nonaktifkan Akun Pelanggan?';
        modalPesan.textContent = `Apakah Anda yakin ingin menonaktifkan akun "${nama}"? Pelanggan tidak dapat login sampai akun diaktifkan kembali.`;
        modalBtnYa.className = 'btn btn-warn';
        modalBtnYa.textContent = 'Ya';
    } else {
        modalIkon.className = 'pl-modal-ico ok';
        modalIkonGlyph.className = 'bi bi-play-circle';
        modalJudul.textContent = 'Aktifkan Akun Pelanggan?';
        modalPesan.textContent = `Apakah Anda yakin ingin mengaktifkan kembali akun "${nama}"?`;
        modalBtnYa.className = 'btn btn-success-soft';
        modalBtnYa.textContent = 'Ya';
    }

    modal.classList.add('open');
}

function bukaModalHapus(actionUrl, nama, jumlahPesanan) {
    modalForm.action = actionUrl;
    modalMethod.value = 'DELETE';
    modalStatusInput.value = '';

    modalIkon.className = 'pl-modal-ico danger';
    modalIkonGlyph.className = 'bi bi-trash3';
    modalJudul.textContent = 'Hapus Data Pelanggan?';

    if (jumlahPesanan > 0) {
        modalPesan.textContent = `Pelanggan "${nama}" memiliki ${jumlahPesanan} riwayat pesanan sehingga tidak dapat dihapus permanen. Gunakan tombol Nonaktifkan sebagai gantinya.`;
        modalBtnYa.style.display = 'none';
    } else {
        modalPesan.textContent = `Apakah Anda yakin ingin menghapus data pelanggan "${nama}" secara permanen? Tindakan ini tidak dapat dibatalkan.`;
        modalBtnYa.style.display = 'inline-flex';
        modalBtnYa.className = 'btn btn-danger';
        modalBtnYa.textContent = 'Ya';
    }

    modal.classList.add('open');
}

function tutupModal() {
    modal.classList.remove('open');
    modalBtnYa.style.display = 'inline-flex';
}

modal.addEventListener('click', (e) => {
    if (e.target === modal) tutupModal();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') tutupModal();
});
</script>
@endpush