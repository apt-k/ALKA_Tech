@extends('layouts.admin')
@section('title', 'Detail Pesanan ' . $pesanan->nomorPesanan())

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-pesanan.css') }}">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $tgl = fn ($d, $f = 'd M Y, H:i') => $d?->copy()->locale('id')->translatedFormat($f) . ' WIB';

    $kustom = $pesanan->jenis_pesanan === 'Kustom';
    $k = $pesanan->kustomisasi;
    $produk = $k?->produk;
    $cust = $pesanan->customer;
    $items = $pesanan->detailPesanan;
    $bayar = $pesanan->infoPembayaran();

    $riwayat = $pesanan->penawaran->sortByDesc('id_penawaran')->values();
    $terbaru = $riwayat->first();
    $adaTawaran = $pesanan->status_pesanan === 'Negosiasi' && $terbaru?->status_penawaran === 'Ditawar';
    $bisaKirim = $kustom && in_array($pesanan->status_pesanan, ['Menunggu Penawaran', 'Negosiasi'], true);
    $nilaiNego = $terbaru ? ($terbaru->harga_tawar ?? $terbaru->harga_final) : null;

    $opsi = $pesanan->opsiStatusAdmin();
    $tahapPenawaran = in_array($pesanan->status_pesanan, ['Menunggu Penawaran', 'Penawaran Dikirim', 'Negosiasi'], true);
    $namaProduk = $produk?->nama_produk ?? $items->first()?->produk?->nama_produk ?? '-';
    $kodeKlien = 'CUST-' . str_pad($pesanan->id_customer, 3, '0', STR_PAD_LEFT);

    $badgePenawaran = [
        'Penawaran Dikirim' => ['Menunggu Pelanggan', 'b-info'],
        'Ditawar' => ['Ditawar Pelanggan', 'b-warn'],
        'Disetujui' => ['Disetujui', 'b-ok'],
        'Ditolak' => ['Ditolak', 'b-bad'],
    ];
@endphp

<div class="po-top">
    <div>
        <div class="crumbs">
            <a href="{{ route('admin.pesanan.index') }}"><i class="bi bi-arrow-left"></i> Pengelolaan Pesanan</a>
            &rsaquo; <b>{{ $pesanan->nomorPesanan() }}</b>
        </div>
        <h1>Detail Pesanan: {{ $pesanan->nomorPesanan() }}</h1>
        <div class="po-tags">
            <span class="po-tag blue">PESANAN {{ strtoupper($pesanan->jenis_pesanan) }}</span>
            <span class="po-tag amber">STATUS: {{ strtoupper($pesanan->status_pesanan) }}</span>
        </div>
    </div>
    <div class="po-btns">
        <button type="button" class="btn btn-white" onclick="window.print()"><i class="bi bi-printer"></i> Cetak SPK</button>
        <button type="button" class="btn btn-primary" id="bukaStatus" @disabled(empty($opsi))>
            <i class="bi bi-list-check"></i> Ubah Status Pesanan
        </button>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-error">
        <ul>@foreach ($errors->all() as $e)<li>{{ ucfirst($e) }}</li>@endforeach</ul>
    </div>
@endif

<div class="po-grid">
    {{-- ===== Kolom kiri ===== --}}
    <div class="po-col">
        <section class="card po-card">
            <div class="po-ch">
                <span class="po-ic"><i class="bi bi-receipt"></i></span>
                <h2>Informasi Pesanan &amp; Pelanggan</h2>
                @if ($kustom && $riwayat->count())<em>REV-{{ str_pad($riwayat->count(), 2, '0', STR_PAD_LEFT) }}</em>@endif
            </div>

            <div class="po-info">
                <div><small>NOMOR PESANAN</small><b>{{ $pesanan->nomorPesanan() }}</b></div>
                <div><small>TANGGAL REGISTRASI</small><b>{{ $tgl($pesanan->tanggal_pesanan) }}</b></div>
                <div><small>KLASIFIKASI PROYEK</small><b><i class="dot"></i> {{ $kustom ? 'Fabrikasi Kustom Arsitektural' : 'Produk Standar Katalog' }}</b></div>
                <div>
                    <small>{{ $kustom ? 'NILAI NEGOSIASI BERJALAN' : 'TOTAL PESANAN' }}</small>
                    @if ($kustom)
                        <b class="blue">{{ $nilaiNego !== null ? $rp($nilaiNego) : 'Belum ada penawaran' }}</b>
                    @else
                        <b class="blue">{{ $rp((float) $pesanan->total_harga + (float) $pesanan->ongkir) }}</b>
                    @endif
                </div>
            </div>

            <div class="po-label">IDENTITAS KLIEN PROYEK</div>
            <div class="po-klien">
                <div><small>Nama Klien</small><b>{{ $cust->nama_customer ?? '-' }}</b><span class="blue">{{ $kodeKlien }}</span></div>
                <div><small>Kontak WhatsApp</small><b>{{ $pesanan->no_hp }}</b><span class="green"><i class="bi bi-check-circle"></i> Dari data pesanan</span></div>
                <div><small>Surat Elektronik</small><b class="wrap-all">{{ $cust->email ?? '-' }}</b><span>Akun Google</span></div>
            </div>

            <div class="po-addr">
                <i class="bi bi-geo-alt"></i>
                <div>
                    <small>ALAMAT PEMASANGAN SITE</small>
                    <p>{{ $pesanan->alamat }}</p>
                    <em>Penerima: {{ $pesanan->nama_penerima }}</em>
                </div>
            </div>
        </section>

        <section class="card po-card">
            <div class="po-ch">
                <span class="po-ic"><i class="bi {{ $kustom ? 'bi-rulers' : 'bi-box-seam' }}"></i></span>
                <h2>{{ $kustom ? 'Spesifikasi Produk Kustom' : 'Item Pesanan Standar' }}</h2>
            </div>

            @if ($kustom)
                <div class="po-prod">
                    <div class="po-pimg">
                        @if ($produk?->foto_url)<img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}">@else<i class="bi bi-image"></i>@endif
                    </div>
                    <div>
                        <div class="po-kat">KATEGORI: {{ strtoupper($produk?->kategori->nama_kategori ?? '-') }}</div>
                        <h3>{{ $produk?->nama_produk ?? 'Produk' }}</h3>
                        <p>Produk dasar katalog &middot; Qty: 1 unit proyek</p>
                    </div>
                </div>

                <div class="po-specs">
                    <div><small>DIMENSI TOTAL BUKAAN</small><b>{{ $k?->ukuran ?: '-' }}</b></div>
                    <div><small>KONFIGURASI MODEL</small><b>{{ $k?->model ?: '-' }}</b></div>
                    <div><small>WARNA / FINISHING</small><b>{{ $k?->warna ?: '-' }}</b></div>
                    <div><small>MATERIAL PROFIL</small><b>{{ $produk?->bahan ?: '-' }}</b></div>
                </div>

                @if ($k?->keterangan)
                    <div class="po-inst">
                        <b><i class="bi bi-chat-left-text"></i> Instruksi Khusus dari Pelanggan:</b>
                        <blockquote>&ldquo;{{ $k->keterangan }}&rdquo;</blockquote>
                    </div>
                @endif
            @else
                <div class="po-items">
                    @forelse ($items as $d)
                        @php $p = $d->produk; @endphp
                        <div class="po-item">
                            <div class="po-pimg sm">
                                @if ($p?->foto_url)<img src="{{ $p->foto_url }}" alt="{{ $p->nama_produk }}">@else<i class="bi bi-image"></i>@endif
                            </div>
                            <div>
                                <b>{{ $p?->nama_produk ?? 'Produk' }}</b>
                                <small>{{ collect([$p?->ukuran, $p?->model, $p?->warna])->filter()->implode(' · ') }}</small>
                            </div>
                            <div class="po-isub">{{ $rp($d->jumlah * $d->harga_satuan) }}<small>{{ $d->jumlah }} &times; {{ $rp($d->harga_satuan) }}</small></div>
                        </div>
                    @empty
                        <div class="po-lock">Rincian produk belum tersedia.</div>
                    @endforelse
                </div>
            @endif
        </section>
    </div>

    {{-- ===== Kolom kanan ===== --}}
    <div class="po-col">
        @if ($kustom)
            <section class="card po-card po-form {{ $bisaKirim ? 'aktif' : '' }}">
                <div class="po-ch">
                    <span class="po-ic sm"><i class="bi bi-calculator"></i></span>
                    <h2>Form Penawaran Harga Admin</h2>
                    <span class="po-flag {{ $bisaKirim ? 'on' : '' }}">{{ $bisaKirim ? 'AKTIF' : 'NONAKTIF' }}</span>
                </div>

                @if ($bisaKirim)
                    <p class="sub" style="margin-bottom:14px">Kirim penawaran harga revisi atau estimasi baru untuk pesanan kustom ini kepada klien.</p>

                    <form method="POST" action="{{ route('admin.pesanan.penawaran', $pesanan->id_pesanan) }}" id="formPenawaran">
                        @csrf
                        <div class="field">
                            <label for="harga_final">Harga Penawaran Final (Rp) <b>*</b></label>
                            <input id="harga_final" name="harga_final" type="number" min="1" step="1" required
                                   value="{{ old('harga_final', $terbaru ? (int) $terbaru->harga_final : '') }}"
                                   data-tawar="{{ $adaTawaran ? (int) $terbaru->harga_tawar : '' }}" placeholder="0">
                            @if ($adaTawaran)
                                <div class="po-hint">
                                    <span>Tawaran Pelanggan: {{ $rp($terbaru->harga_tawar) }}</span>
                                    <span id="selisih" class="blue"></span>
                                </div>
                            @endif
                        </div>

                        <div class="field">
                            <label for="estimasi_pengerjaan">Estimasi Waktu Pengerjaan &amp; Instalasi <b>*</b></label>
                            <input id="estimasi_pengerjaan" name="estimasi_pengerjaan" maxlength="100" required
                                   value="{{ old('estimasi_pengerjaan', $terbaru->estimasi_pengerjaan ?? '') }}" placeholder="contoh: 10 - 14 Hari Kerja">
                        </div>

                        <div class="field">
                            <label for="catatan">Catatan Penawaran &amp; Lingkup Garansi</label>
                            <textarea id="catatan" name="catatan" maxlength="1000" placeholder="Rincian yang sudah termasuk pada harga, garansi, dan lain-lain.">{{ old('catatan') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block"><i class="bi bi-send"></i> Kirim Penawaran ke Klien</button>
                    </form>
                @else
                    <div class="po-lock">
                        <i class="bi bi-lock"></i>
                        @if ($pesanan->status_pesanan === 'Penawaran Dikirim')
                            Penawaran sudah dikirim. Menunggu tanggapan pelanggan.
                        @elseif ($pesanan->status_pesanan === 'Dibatalkan')
                            Pesanan dibatalkan, penawaran tidak dapat dikirim.
                        @else
                            Penawaran sudah disepakati. Form dikunci.
                        @endif
                    </div>
                @endif
            </section>

            <section class="card po-card">
                <div class="po-ch">
                    <span class="po-ic sm"><i class="bi bi-clock-history"></i></span>
                    <h2>Riwayat Negosiasi</h2>
                    <em>{{ $riwayat->count() }} Penawaran Tercatat</em>
                </div>

                @if ($adaTawaran)
                    <div class="po-alert">
                        <b><i class="bi bi-bell"></i> Tawaran Pelanggan Aktif: {{ $rp($terbaru->harga_tawar) }}</b>
                        <p>Klien mengajukan penyesuaian harga. Harap tentukan keputusan penawaran berikut:</p>
                        <div class="po-dec">
                            <form method="POST" action="{{ route('admin.pesanan.tawaran.setujui', $pesanan->id_pesanan) }}"
                                  onsubmit="return confirm('Setujui tawaran {{ $rp($terbaru->harga_tawar) }}? Pesanan akan menunggu pembayaran.')">
                                @csrf
                                <button type="submit" class="d-ok"><i class="bi bi-check-circle"></i> Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.pesanan.tawaran.tolak', $pesanan->id_pesanan) }}"
                                  onsubmit="return confirm('Tolak tawaran pelanggan? Pesanan akan dibatalkan.')">
                                @csrf
                                <button type="submit" class="d-no"><i class="bi bi-x-circle"></i> Tolak</button>
                            </form>
                            <button type="button" class="d-re" id="tawarBalik"><i class="bi bi-arrow-left-right"></i> Tawar Balik</button>
                        </div>
                    </div>
                @endif

                @if ($riwayat->isEmpty())
                    <div class="po-lock">Belum ada penawaran untuk pesanan ini.</div>
                @else
                    <ol class="po-tl">
                        @foreach ($riwayat as $t)
                            @if ($t->harga_tawar !== null)
                                <li class="amber">
                                    <div class="po-tl-h"><b>Tawaran Balik Klien</b><span>{{ $tgl($t->updated_at, 'd M Y • H:i') }}</span></div>
                                    <div class="po-tl-b">
                                        <strong>{{ $rp($t->harga_tawar) }}</strong>
                                        @if ($adaTawaran && $loop->first)<em class="amber">Menunggu Tanggapan Admin</em>@endif
                                    </div>
                                </li>
                            @endif
                            <li class="blue">
                                <div class="po-tl-h">
                                    <b>{{ $loop->last ? 'Penawaran Awal Admin' : 'Penawaran Revisi Admin' }}</b>
                                    <span>{{ $tgl($t->tanggal_penawaran, 'd M Y • H:i') }}</span>
                                </div>
                                <div class="po-tl-b col">
                                    <div>
                                        <strong class="{{ $t->harga_tawar !== null ? 'coret' : '' }}">{{ $rp($t->harga_final) }}</strong>
                                        <small>Est: {{ $t->estimasi_pengerjaan }}</small>
                                        <span class="badge {{ $badgePenawaran[$t->status_penawaran][1] ?? 'b-gray' }}">{{ $badgePenawaran[$t->status_penawaran][0] ?? $t->status_penawaran }}</span>
                                    </div>
                                    @if ($t->catatan)<p>{{ $t->catatan }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif

        <section class="card po-card">
            <div class="po-ch">
                <span class="po-ic sm"><i class="bi bi-wallet2"></i></span>
                <h2>Pembayaran</h2>
                <span class="badge {{ $bayar['lunas'] ? 'b-ok' : 'b-warn' }}">{{ $bayar['lunas'] ? 'Lunas' : 'Belum Lunas' }}</span>
            </div>

            <div class="po-kv"><span>Harga pesanan</span><b>{{ $pesanan->total_harga !== null ? $rp($pesanan->total_harga) : 'Menunggu penawaran' }}</b></div>
            <div class="po-kv"><span>Ongkos kirim</span><b>{{ $rp($pesanan->ongkir) }}</b></div>
            <div class="po-kv tot"><span>Total tagihan</span><b>{{ $rp($bayar['tagihan']) }}</b></div>
            <div class="po-kv"><span>Sudah dibayar</span><b>{{ $rp($bayar['dibayar']) }}</b></div>

            @if ($pesanan->transaksi->isNotEmpty())
                <div class="po-label" style="margin-top:18px">RIWAYAT TRANSAKSI MIDTRANS</div>
                @foreach ($pesanan->transaksi->sortByDesc('id_transaksi') as $trx)
                    <div class="po-trx">
                        <div>
                            <b>{{ $trx->order_id_midtrans }}</b>
                            <small>{{ $trx->metode_pembayaran ? ucwords(str_replace('_', ' ', $trx->metode_pembayaran)) : 'Metode belum dipilih' }}
                                &middot; {{ $tgl(\Illuminate\Support\Carbon::parse($trx->tanggal_transaksi), 'd M Y, H:i') }}</small>
                        </div>
                        <div class="r">
                            {{ $rp($trx->jumlah_bayar) }}
                            <span class="badge {{ in_array($trx->status_pembayaran, ['settlement', 'capture']) ? 'b-ok' : (in_array($trx->status_pembayaran, ['pending']) ? 'b-warn' : 'b-bad') }}">{{ $trx->status_pembayaran }}</span>
                        </div>
                    </div>
                @endforeach
            @endif
        </section>
    </div>
</div>

{{-- ===== Modal Ubah Status ===== --}}
@if (! empty($opsi))
<dialog id="modalStatus" class="po-modal">
    <form method="POST" action="{{ route('admin.pesanan.status', $pesanan->id_pesanan) }}">
        @csrf
        <div class="po-mh">
            <div>
                <small><i class="bi bi-clipboard-check"></i> WORKFLOW KONTROL FABRIKASI</small>
                <h2>Ubah Status Pesanan</h2>
                <p>Perbarui tahapan progres pemrosesan pesanan fabrikasi aluminium &amp; kaca.</p>
            </div>
            <button type="button" class="po-x" data-tutup aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="po-mb">
            <div class="po-ctx">
                <div class="po-ctx-h"><b>RINGKASAN KONTEKS PESANAN</b><span>WORK ORDER #{{ str_pad($pesanan->id_pesanan, 3, '0', STR_PAD_LEFT) }}</span></div>
                <div class="po-ctx-g">
                    <div><small>Nomor Pesanan</small><b>{{ $pesanan->nomorPesanan() }}</b></div>
                    <div><small>Nama Pelanggan</small><b>{{ $cust->nama_customer ?? '-' }} <i>{{ $kodeKlien }}</i></b></div>
                    <div class="w"><small>Nama Produk</small><b>{{ $namaProduk }}</b></div>
                    <div><small>Status Pesanan Saat Ini</small><span class="badge b-info">&bull; {{ $pesanan->status_pesanan }}</span></div>
                    <div>
                        <small>Status Pembayaran</small>
                        @if ($bayar['lunas'])
                            <span class="badge b-ok"><i class="bi bi-check-circle"></i> Lunas ({{ $rp($bayar['dibayar']) }})</span>
                        @else
                            <span class="badge b-bad"><i class="bi bi-exclamation-triangle"></i> Belum Lunas ({{ $rp($bayar['dibayar']) }} / {{ $rp($bayar['tagihan']) }})</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="po-pick"><b>Pilih Status Baru <i>*</i></b><span>Sesuai SOP Produksi</span></div>

            @foreach ($opsi as $o)
                <label class="po-opt {{ $o['aktif'] ? 'now' : '' }} {{ $o['terkunci'] ? 'lock' : '' }} {{ $o['bahaya'] ? 'danger' : '' }}">
                    <input type="radio" name="status" value="{{ $o['status'] }}" @checked($o['aktif']) @disabled($o['terkunci'])>
                    <div>
                        <div class="po-opt-t">
                            <b>{{ $o['status'] }}</b>
                            @if ($o['aktif'])<span class="tg blue">Aktif Sekarang</span>@endif
                            @if ($o['terkunci'])<span class="tg"><i class="bi bi-lock"></i> Terkunci</span>@endif
                            @if ($o['final'])<span class="tg green">Final Tahap</span>@endif
                        </div>
                        <p>{{ $o['uraian'] }}</p>
                    </div>
                </label>
            @endforeach

            @if (collect($opsi)->contains('terkunci', true))
                <div class="po-rule">
                    <b><i class="bi bi-shield-exclamation"></i> Aturan Sistem: Pembayaran Diperlukan</b>
                    <p>Pesanan belum dibayar dan belum dapat dikerjakan. Status pembayaran harus berstatus &ldquo;Sudah Dibayar&rdquo; sebelum tim workshop memulai pengerjaan.</p>
                </div>
            @endif

            @if ($tahapPenawaran)
                <div class="po-rule info">
                    <b><i class="bi bi-info-circle"></i> Tahap Penawaran</b>
                    <p>Status pesanan mengikuti proses penawaran harga. Pada tahap ini pesanan hanya dapat dibatalkan.</p>
                </div>
            @endif
        </div>

        <div class="po-mf">
            <span><i class="dot"></i> AUTH: {{ auth('admin')->user()->nama_admin }}</span>
            <div>
                <button type="button" class="btn btn-white" data-tutup>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan Perubahan</button>
            </div>
        </div>
    </form>
</dialog>
@endif
@endsection

@push('scripts')
<script>
    const modal = document.getElementById('modalStatus');
    document.getElementById('bukaStatus')?.addEventListener('click', () => modal?.showModal());
    modal?.querySelectorAll('[data-tutup]').forEach(b => b.addEventListener('click', () => modal.close()));
    modal?.addEventListener('click', e => { if (e.target === modal) modal.close(); });

    const harga = document.getElementById('harga_final');
    const selisih = document.getElementById('selisih');
    if (harga && selisih) {
        const tawar = Number(harga.dataset.tawar || 0);
        const hitung = () => {
            if (!tawar) return;
            const d = (Number(harga.value) || 0) - tawar;
            selisih.textContent = 'Selisih: ' + (d >= 0 ? '+' : '-') + 'Rp ' + Math.abs(d).toLocaleString('id-ID');
        };
        harga.addEventListener('input', hitung);
        hitung();
    }

    document.getElementById('tawarBalik')?.addEventListener('click', () => {
        document.getElementById('formPenawaran')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        harga?.focus();
    });
</script>
@endpush