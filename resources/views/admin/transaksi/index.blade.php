@extends('layouts.admin')
@section('title', 'Pengelolaan Transaksi')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-transaksi.css') }}">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $adaFilter = collect(['q', 'dari', 'sampai', 'status'])->contains(fn ($k) => filled(request($k)));
    $opsiStatus = ['berhasil' => 'Berhasil', 'menunggu' => 'Menunggu', 'gagal' => 'Gagal', 'kedaluwarsa' => 'Kedaluwarsa', 'dibatalkan' => 'Dibatalkan'];
@endphp

<div class="tx-head">
    <div>
        <div class="tx-title">
            <h1>Pengelolaan Transaksi</h1>
            <span class="tx-sync"><i class="dot g"></i> Sinkronisasi Otomatis Midtrans</span>
        </div>
        <p class="sub">Pantau seluruh pembayaran pelanggan yang diproses melalui Midtrans.</p>
    </div>
    <div class="tx-actions">
        <div class="tx-dd">
            <button type="button" class="btn btn-white" id="btnKolom"><i class="bi bi-sliders"></i> Atur Kolom</button>
            <div class="tx-menu" id="menuKolom" hidden>
                <label><input type="checkbox" data-kolom="id" checked> ID Transaksi</label>
                <label><input type="checkbox" data-kolom="pesanan" checked> Nomor Pesanan</label>
                <label><input type="checkbox" data-kolom="pelanggan" checked> Nama Pelanggan</label>
                <label><input type="checkbox" data-kolom="tanggal" checked> Tanggal &amp; Waktu</label>
                <label><input type="checkbox" data-kolom="metode" checked> Metode Bayar</label>
            </div>
        </div>
        <a href="{{ route('admin.transaksi.unduh', request()->query()) }}" class="btn btn-white"><i class="bi bi-download"></i> Unduh Rekap CSV</a>
        <form method="POST" action="{{ route('admin.transaksi.sinkron') }}">
            @csrf
            <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-repeat"></i> Periksa Status Gateway</button>
        </form>
    </div>
</div>

<div class="tx-stats">
    <div class="card tx-stat">
        <div class="tx-sh"><span>TOTAL TRANSAKSI MASUK</span><i class="bi bi-receipt blue"></i></div>
        <div class="tx-sv">{{ $rp($stat['semua'][1]) }}</div>
        <div class="tx-ss"><b>{{ $stat['semua'][0] }} Transaksi</b> &middot; Total keseluruhan</div>
    </div>
    <div class="card tx-stat">
        <div class="tx-sh"><span class="g">PEMBAYARAN BERHASIL</span><i class="bi bi-check-circle green"></i></div>
        <div class="tx-sv">{{ $rp($stat['berhasil'][1]) }}</div>
        <div class="tx-ss"><b class="g">{{ $stat['berhasil'][0] }} Berhasil</b> <em class="tx-rate">{{ $stat['tingkat'] }}% Tingkat Sukses</em></div>
    </div>
    <div class="card tx-stat">
        <div class="tx-sh"><span class="a">MENUNGGU PEMBAYARAN</span><i class="bi bi-clock amber"></i></div>
        <div class="tx-sv">{{ $rp($stat['menunggu'][1]) }}</div>
        <div class="tx-ss"><b class="a">{{ $stat['menunggu'][0] }} Tertunda</b> &middot; Menunggu settlement</div>
    </div>
    <div class="card tx-stat">
        <div class="tx-sh"><span class="r">GAGAL / KEDALUWARSA</span><i class="bi bi-x-circle red"></i></div>
        <div class="tx-sv">{{ $rp($stat['gagal'][1]) }}</div>
        <div class="tx-ss"><b class="r">{{ $stat['gagal'][0] }} Transaksi</b> &middot; Gagal, batal, atau habis waktu</div>
    </div>
</div>

<div class="card tx-notice">
    <i class="bi bi-shield-check"></i>
    <p><b>Kepatuhan Rekonsiliasi Otomatis:</b> Status transaksi diperbarui otomatis dari Midtrans. Demi integritas pembukuan ALKA.TECH, admin tidak dapat mengubah status transaksi secara manual.</p>
</div>

<form method="GET" action="{{ route('admin.transaksi.index') }}" class="card tx-filter">
    <div class="tx-f">
        <label for="q">Cari Transaksi / Pesanan</label>
        <div class="search"><i class="bi bi-search"></i>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Cari ID transaksi, no. pesanan, pelanggan...">
        </div>
    </div>
    <div class="tx-f">
        <label for="dari">Dari Tanggal</label>
        <input id="dari" type="date" name="dari" value="{{ request('dari') }}">
    </div>
    <div class="tx-f">
        <label for="sampai">Sampai Tanggal</label>
        <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}">
    </div>
    <div class="tx-f">
        <label for="status">Status Pembayaran</label>
        <select id="status" name="status">
            <option value="">Semua Status</option>
            @foreach ($opsiStatus as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </div>
    <div class="tx-fb">
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
        <a href="{{ route('admin.transaksi.index') }}" class="btn btn-ghost" title="Atur ulang"><i class="bi bi-arrow-counterclockwise"></i></a>
    </div>
</form>

<section class="card">
    <div class="tbl-wrap">
        <table class="tbl tx-tbl" id="txTbl">
            <thead>
                <tr>
                    <th>No.</th>
                    <th class="c-id">ID Transaksi (Midtrans)</th>
                    <th class="c-pesanan">Nomor Pesanan</th>
                    <th class="c-pelanggan">Nama Pelanggan</th>
                    <th class="c-tanggal">Tanggal &amp; Waktu</th>
                    <th class="c-metode">Metode Bayar</th>
                    <th style="text-align:right">Jumlah (IDR)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $t)
                    @php
                        $p = $t->pesanan;
                        $c = $p?->customer;
                        [$teks, $kelas] = \App\Models\Transaksi::labelStatusDari($t->status_pembayaran);
                        [$badge, $ket] = \App\Models\Transaksi::labelMetode($t->metode_pembayaran);
                        $waktu = $t->tanggal_transaksi->copy()->timezone('Asia/Jakarta')->locale('id');
                    @endphp
                    <tr class="tx-row" tabindex="0" data-url="{{ route('admin.transaksi.detail', $t->id_transaksi) }}">
                        <td>{{ $transaksi->firstItem() + $loop->index }}</td>
                        <td class="c-id">
                            <span class="tx-id">{{ $t->order_id_midtrans }}</span>
                            <button type="button" class="tx-copy" data-copy="{{ $t->order_id_midtrans }}" title="Salin ID"><i class="bi bi-copy"></i></button>
                        </td>
                        <td class="c-pesanan"><span class="tx-psn">{{ $p?->nomorPesanan() ?? '-' }}</span></td>
                        <td class="c-pelanggan"><b>{{ $c->nama_customer ?? '-' }}</b><small>{{ $c->email ?? '-' }}</small></td>
                        <td class="c-tanggal">{{ $waktu->translatedFormat('d M Y') }}<small>{{ $waktu->format('H:i') }} WIB</small></td>
                        <td class="c-metode"><span class="tx-mb">{{ $badge }}</span> <span class="tx-mk">{{ $ket }}</span></td>
                        <td class="tx-amt">{{ $rp($t->jumlah_bayar) }}</td>
                        <td><span class="tx-st {{ $kelas }}"><i class="dot"></i> {{ $teks }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:#6b7280;padding:44px">
                            {{ $adaFilter ? 'Data tidak ditemukan.' : 'Belum ada transaksi.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="tbl-foot">
        <span>Menampilkan {{ $transaksi->firstItem() ?? 0 }} sampai {{ $transaksi->lastItem() ?? 0 }} dari {{ $transaksi->total() }} transaksi</span>

        @if ($transaksi->hasPages())
            <div class="pager">
                @if ($transaksi->onFirstPage())
                    <span class="off">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $transaksi->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif

                @foreach ($transaksi->getUrlRange(max(1, $transaksi->currentPage() - 2), min($transaksi->lastPage(), $transaksi->currentPage() + 2)) as $page => $url)
                    <a href="{{ $url }}" class="{{ $page == $transaksi->currentPage() ? 'on' : '' }}">{{ $page }}</a>
                @endforeach

                @if ($transaksi->hasMorePages())
                    <a href="{{ $transaksi->nextPageUrl() }}">Selanjutnya &rsaquo;</a>
                @else
                    <span class="off">Selanjutnya &rsaquo;</span>
                @endif
            </div>
        @endif
    </div>
</section>

<div class="tx-info3">
    <div class="card"><i class="bi bi-wallet2"></i><div><b>Rekonsiliasi Bank Otomatis</b><p>Pembayaran yang terverifikasi (Berhasil) diteruskan ke rekening usaha sesuai jadwal settlement Midtrans.</p></div></div>
    <div class="card"><i class="bi bi-shield-lock"></i><div><b>Protokol Webhook &amp; Keamanan</b><p>Notifikasi pembayaran dari Midtrans divalidasi keasliannya dengan Server Key sebelum status transaksi diubah.</p></div></div>
    <div class="card"><i class="bi bi-question-circle"></i><div><b>Bantuan Rekonsiliasi</b><p>Jika pelanggan sudah membayar tetapi status masih Menunggu, tekan Periksa Status Gateway atau minta pelanggan memeriksa batas waktu pembayarannya.</p></div></div>
</div>

{{-- ===== Popup Detail Transaksi ===== --}}
<dialog id="modalTrx" class="tx-modal">
    <div class="tx-mh">
        <span class="tx-shield"><i class="bi bi-shield-check"></i></span>
        <div>
            <h2>Detail Transaksi Midtrans <span class="tx-st" id="mStatus"></span></h2>
            <p>Informasi transaksi dari Midtrans Payment Gateway</p>
        </div>
        <button type="button" class="tx-x" data-tutup aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </div>

    <div class="tx-mb">
        <div id="mMuat" class="tx-muat">Memuat detail transaksi...</div>
        <div id="mGagal" class="tx-gagal" hidden></div>

        <div id="mIsi" hidden>
            <div class="tx-banner">
                <i class="bi bi-patch-check"></i>
                <div>
                    <b>Tersinkronisasi dari Midtrans</b>
                    <p id="mSumber"></p>
                </div>
            </div>

            <div class="tx-3">
                <div class="tx-c">
                    <h4><i class="bi bi-receipt"></i> DATA TRANSAKSI</h4>
                    <small>ID TRANSAKSI SISTEM</small><b id="mKode"></b>
                    <small>ORDER ID MIDTRANS</small><b class="kecil" id="mOrder"></b>
                    <small>MIDTRANS REFERENCE ID</small><b class="kecil" id="mRef"></b>
                    <small>WAKTU DIBUAT</small><b id="mDibuat"></b>
                    <small>WAKTU PENYELESAIAN</small><b class="hijau" id="mSelesai"></b>
                    <div class="tx-bt"><span>Fraud Status:</span><b id="mFraud"></b></div>
                </div>

                <div class="tx-c">
                    <h4><i class="bi bi-person-vcard"></i> DATA PESANAN &amp; KLIEN</h4>
                    <small>NOMOR PESANAN</small><b><a id="mPesanan" href="#" class="blue"></a></b>
                    <p class="tx-prod" id="mProduk"></p>
                    <small>NAMA PELANGGAN</small><b id="mNama"></b>
                    <small>EMAIL</small><b class="kecil" id="mEmail"></b>
                    <small>NOMOR WHATSAPP / TELP</small><b id="mTelp"></b>
                </div>

                <div class="tx-c">
                    <h4><i class="bi bi-wallet2"></i> FINANSIAL &amp; KANAL</h4>
                    <small>METODE PEMBAYARAN</small><b><span class="tx-mb" id="mBadge"></span> <span id="mMetode"></span></b>
                    <small>NOMOR VIRTUAL ACCOUNT / KODE</small><b id="mVa"></b>
                    <small>BANK / ACQUIRER</small><b id="mBank"></b>
                    <div class="tx-bt tot"><span>Total Tagihan:</span><b id="mTotal"></b></div>
                </div>
            </div>

            <div class="tx-log">
                <h4><i class="bi bi-clock-history"></i> MIDTRANS AUDIT TRAIL &amp; LIFECYCLE</h4>
                <ol id="mLog"></ol>
            </div>
        </div>
    </div>

    <div class="tx-mf">
        <span>Data bersumber dari Midtrans Payment Gateway</span>
        <div>
            <button type="button" class="btn btn-white" id="mCetak"><i class="bi bi-printer"></i> Cetak Bukti Transaksi</button>
            <button type="button" class="btn btn-ghost" data-tutup>Tutup</button>
        </div>
    </div>
</dialog>
@endsection

@push('scripts')
<script>
    const modal = document.getElementById('modalTrx');
    const el = id => document.getElementById(id);
    const isiTeks = (id, v, kosong = '-') => { el(id).textContent = (v === null || v === undefined || v === '') ? kosong : v; };
    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');

    function isi(d) {
        el('mStatus').className = 'tx-st ' + d.status.kelas;
        el('mStatus').textContent = d.status.teks + ' (' + d.status.mentah + ')';

        isiTeks('mSumber', d.sumber === 'midtrans'
            ? 'Status pembayaran diambil langsung dari Midtrans dan tidak dapat diubah secara manual oleh admin demi keperluan audit.'
            : 'Midtrans tidak dapat dihubungi atau transaksi belum tercatat di Midtrans. Menampilkan data yang tersimpan di sistem.');

        isiTeks('mKode', d.kode);
        isiTeks('mOrder', d.order_id);
        isiTeks('mRef', d.reference_id);
        isiTeks('mDibuat', d.waktu_dibuat);
        isiTeks('mSelesai', d.waktu_selesai, 'Belum selesai');
        isiTeks('mFraud', d.fraud ? d.fraud.toUpperCase() : null);

        const a = el('mPesanan');
        a.textContent = d.pesanan.nomor || '-';
        a.href = d.pesanan.url || '#';
        isiTeks('mProduk', d.pesanan.produk, '');
        isiTeks('mNama', d.pelanggan.nama + (d.pelanggan.kode ? '  (' + d.pelanggan.kode + ')' : ''));
        isiTeks('mEmail', d.pelanggan.email);
        isiTeks('mTelp', d.pelanggan.telepon);

        isiTeks('mBadge', d.metode.badge);
        isiTeks('mMetode', d.metode.keterangan, '');
        isiTeks('mVa', d.metode.nomor_va);
        isiTeks('mBank', d.metode.bank || d.metode.acquirer);
        isiTeks('mTotal', rp(d.total));

        const ol = el('mLog');
        ol.replaceChildren();
        d.log.forEach(e => {
            const li = document.createElement('li');
            li.className = 'lg ' + e.kelas;
            const h = document.createElement('div');
            h.className = 'lg-h';
            const b = document.createElement('b');
            b.textContent = e.judul;
            const w = document.createElement('span');
            w.textContent = e.waktu;
            h.append(b, w);
            const p = document.createElement('p');
            p.textContent = e.uraian;
            li.append(h, p);
            ol.append(li);
        });

        el('mMuat').hidden = true;
        el('mIsi').hidden = false;
    }

    async function bukaDetail(url) {
        el('mMuat').hidden = false;
        el('mIsi').hidden = true;
        el('mGagal').hidden = true;
        el('mStatus').className = 'tx-st';
        el('mStatus').textContent = '';
        modal.showModal();

        try {
            const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const d = await r.json();
            if (!r.ok) throw new Error(d.pesan || 'Detail transaksi gagal dimuat.');
            isi(d);
        } catch (e) {
            el('mMuat').hidden = true;
            el('mGagal').hidden = false;
            el('mGagal').textContent = e.message || 'Detail transaksi gagal dimuat.';
        }
    }

    document.querySelectorAll('.tx-row').forEach(tr => {
        tr.addEventListener('click', () => bukaDetail(tr.dataset.url));
        tr.addEventListener('keydown', e => { if (e.key === 'Enter') bukaDetail(tr.dataset.url); });
    });

    document.querySelectorAll('.tx-copy').forEach(b => b.addEventListener('click', e => {
        e.stopPropagation();
        navigator.clipboard?.writeText(b.dataset.copy);
        const ikon = b.querySelector('i');
        ikon.className = 'bi bi-check2';
        setTimeout(() => { ikon.className = 'bi bi-copy'; }, 1200);
    }));

    modal.querySelectorAll('[data-tutup]').forEach(b => b.addEventListener('click', () => modal.close()));
    modal.addEventListener('click', e => { if (e.target === modal) modal.close(); });

    el('mCetak').addEventListener('click', () => {
        document.body.classList.add('cetak-trx');
        window.print();
        document.body.classList.remove('cetak-trx');
    });

    // Atur kolom (pilihan disimpan di browser)
    const tbl = el('txTbl');
    const menu = el('menuKolom');
    let simpan = {};
    try { simpan = JSON.parse(localStorage.getItem('txKolom') || '{}'); } catch (e) {}

    menu.querySelectorAll('input[data-kolom]').forEach(cb => {
        const k = cb.dataset.kolom;
        cb.checked = simpan[k] !== false;
        tbl.classList.toggle('hide-c-' + k, simpan[k] === false);

        cb.addEventListener('change', () => {
            simpan[k] = cb.checked;
            tbl.classList.toggle('hide-c-' + k, !cb.checked);
            try { localStorage.setItem('txKolom', JSON.stringify(simpan)); } catch (e) {}
        });
    });

    el('btnKolom').addEventListener('click', e => { e.stopPropagation(); menu.hidden = !menu.hidden; });
    document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.hidden = true; });
</script>
@endpush