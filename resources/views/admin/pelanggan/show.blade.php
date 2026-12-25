@extends('layouts.admin')
@section('title', 'Detail Pelanggan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-pelanggan.css') }}">
@endpush

@section('content')
@php
    $isAktif = ($customer->status_akun ?? 'Aktif') === 'Aktif';
    $targetStatus = $isAktif ? 'Nonaktif' : 'Aktif';
@endphp

<div class="crumbs">Admin / <a href="{{ route('admin.pelanggan.index') }}">Data Pelanggan</a></div>
<h1>Detail Pelanggan</h1>

<a href="{{ route('admin.pelanggan.index') }}" class="pl-back">
    <i class="bi bi-arrow-left"></i> Kembali ke Data Pelanggan
</a>

<section class="card pl-detail-card">
    <div class="pl-detail-head">
        <h2>Informasi Pelanggan</h2>
        <span class="pl-badge {{ $isAktif ? 'pl-badge-aktif' : 'pl-badge-nonaktif' }}">
            {{ $customer->status_akun ?? 'Aktif' }}
        </span>
    </div>

    <div class="pl-detail-grid">
        <div class="pl-detail-item">
            <label>Nama</label>
            <p>{{ $customer->nama_customer }}</p>
        </div>

        <div class="pl-detail-item">
            <label>Email</label>
            <p>{{ $customer->email }}</p>
        </div>

        <div class="pl-detail-item">
            <label>Telepon</label>
            <p>{{ $customer->no_hp ?: '-' }}</p>
        </div>

        <div class="pl-detail-item">
            <label>Alamat</label>
            <p>{{ $customer->alamat ?: '-' }}</p>
        </div>

        <div class="pl-detail-item">
            <label>Kode Pelanggan</label>
            <p>{{ $customer->kodePelanggan() }}</p>
        </div>

        <div class="pl-detail-item">
            <label>Tanggal Bergabung</label>
            <p>
                {{ $customer->created_at ? $customer->created_at->copy()->locale('id')->translatedFormat('d M Y') : '-' }}
            </p>
        </div>
    </div>

    <div class="pl-detail-actions">
        <button
            type="button"
            class="btn {{ $isAktif ? 'btn-warn' : 'btn-success-soft' }}"
            onclick="bukaModalStatus(
                '{{ route('admin.pelanggan.status', $customer->id_customer) }}',
                '{{ addslashes($customer->nama_customer) }}',
                '{{ $targetStatus }}'
            )"
        >
            <i class="bi {{ $isAktif ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
            {{ $isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
        </button>

        <button
            type="button"
            class="btn btn-danger"
            onclick="bukaModalHapus(
                '{{ route('admin.pelanggan.destroy', $customer->id_customer) }}',
                '{{ addslashes($customer->nama_customer) }}',
                {{ (int) $customer->pesanan_count }}
            )"
        >
            <i class="bi bi-trash3"></i> Hapus Pelanggan
        </button>
    </div>
</section>

{{-- Modal Konfirmasi (Ya / Batal) --}}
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
        modalPesan.textContent = `Pelanggan "${nama}" memiliki ${jumlahPesanan} riwayat pesanan sehingga tidak dapat dihapus permanen. Gunakan tombol Nonaktifkan Akun sebagai gantinya.`;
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