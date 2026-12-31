@extends('layouts.app')
@section('title', 'Detail Penawaran Harga')

@section('content')
<link rel="stylesheet" href="{{ asset('css/riwayat.css') }}">
<link rel="stylesheet" href="{{ asset('css/penawaran.css') }}">

@if (isset($order))
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $k = $order->kustomisasi;
    $produk = $k?->produk;
    $tawar = $order->penawaranTerbaru();
    $kode = $order->nomorPesanan();
    $unit = max(1, (int) $order->detailPesanan->sum('jumlah'));
    $ongkir = (float) $order->ongkir;
    $hargaProduk = $tawar ? $tawar->hargaSepakat() : null;
    $total = $hargaProduk !== null ? $hargaProduk + $ongkir : null;
    $namaAdmin = $order->admin->nama_admin ?? 'Admin ALKA Tech';

    $respon = match ($tawar?->status_penawaran) {
        'Penawaran Dikirim' => 'Menunggu Tanggapan',
        'Ditawar' => 'Menunggu Balasan Admin',
        'Disetujui' => 'Disetujui',
        'Ditolak' => 'Ditolak',
        default => 'Menunggu Penawaran',
    };
    $bisaTanggapi = $order->status_pesanan === 'Penawaran Dikirim' && $tawar?->status_penawaran === 'Penawaran Dikirim';
    $perluBayar = $order->status_pesanan === 'Menunggu Pembayaran' && $order->total_harga !== null;
    $sedangDitinjau = $order->status_pesanan === 'Negosiasi';

    $pesanAdmin = $tawar
        ? ($tawar->catatan ?: 'Berikut penawaran untuk spesifikasi yang Anda ajukan. Silakan tinjau rincian biaya, kemudian terima, tolak, atau ajukan penawaran balik.')
        : 'Pengajuan Anda sudah kami terima. Admin sedang menyiapkan penawaran harga, dan rinciannya akan tampil di halaman ini.';
    $diperbarui = ($tawar?->updated_at ?? $order->updated_at)?->copy()->locale('id')->diffForHumans();
    $tahap = $order->tahapPelacakan();
    $usaha = \App\Models\TentangUsaha::first();
    $wa = preg_replace('/\D+/', '', (string) $usaha?->no_telepon);
    if ($wa !== '' && str_starts_with($wa, '0')) {
        $wa = '62' . substr($wa, 1);
    }
@endphp

<div class="wrap">
    <nav class="dp-crumbs">
        <a href="{{ route('katalog.index') }}"><i class="bi bi-house-door"></i> Beranda</a> <i class="bi bi-chevron-right"></i>
        <a href="{{ route('riwayat.index') }}">Riwayat Pesanan</a> <i class="bi bi-chevron-right"></i>
        <b>Detail Penawaran Harga</b>
    </nav>

    <header class="dp-head">
        <div>
            <span class="dp-pill"><i class="dot"></i> PENAWARAN RESMI ADMIN</span>
            <h1>Detail Penawaran Harga</h1>
            <p>Kode Pengajuan: <b>{{ $kode }}</b> · {{ $tawar ? 'Penawaran dari admin untuk pelanggan' : 'Pengajuan kustom Anda' }}</p>
        </div>
        <div class="dp-respon">
            <div>
                <small>STATUS RESPON</small>
                <b>{{ $respon }}</b>
            </div>
            <span class="ic"><i class="bi bi-clipboard-check"></i></span>
        </div>
    </header>

    <div class="dp-grid">
        {{-- Kiri: spesifikasi yang diajukan --}}
        <section class="dp-card dp-left">
            <div class="dp-ttl">
                <div>
                    <div class="dp-kicker">KUSTOMISASI FURNITUR</div>
                    <h2>{{ $produk?->nama_produk ?? 'Produk' }} · Pesanan kustom</h2>
                </div>
                <span class="dp-badge"><i class="bi bi-patch-check"></i> {{ $tawar ? 'Spesifikasi Custom Terverifikasi' : 'Spesifikasi Custom Diajukan' }}</span>
            </div>

            <div class="dp-photo">
                @if ($produk?->foto_url)
                    <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}">
                @else
                    <i class="bi bi-image"></i>
                @endif
                <div class="dp-cap"><span><i class="bi bi-box-seam"></i> Produk dasar: {{ $produk?->nama_produk ?? '-' }}</span></div>
            </div>

            @if ($produk?->bahan || $produk?->model)
                <div class="dp-chips">
                    @if ($produk?->bahan)
                        <div><span class="ic"><i class="bi bi-rulers"></i></span><small>Bahan Profil</small><b>{{ $produk->bahan }}</b></div>
                    @endif
                    @if ($produk?->model)
                        <div><span class="ic"><i class="bi bi-shield-check"></i></span><small>Model Dasar</small><b>{{ $produk->model }}</b></div>
                    @endif
                </div>
            @endif

            <div class="dp-sec">
                <h3>Spesifikasi yang diajukan</h3>
                <span>1 Paket Fabrikasi</span>
            </div>

            <div class="dp-specs">
                <div><small>KOMPOSISI BAHAN</small><b>{{ $produk?->bahan ?: '-' }}</b><em>Jumlah: {{ $unit }} unit pesanan</em></div>
                <div><small>DIMENSI (P × L × T)</small><b>{{ $k?->ukuran ?: '-' }}</b><em>Sesuai ukuran yang Anda ajukan</em></div>
                <div><small>TIPE BUKAAN / MODEL</small><b>{{ $k?->model ?: '-' }}</b><em>Sesuai model yang Anda pilih</em></div>
                <div><small>FINISHING &amp; WARNA</small><b>{{ $k?->warna ?: '-' }}</b><em>Sesuai warna yang Anda pilih</em></div>
            </div>

            @if ($k?->keterangan)
                <div class="dp-note">
                    <i class="bi bi-pencil-square"></i>
                    <div><b>Catatan tambahan pemesan:</b><p>{{ $k->keterangan }}</p></div>
                </div>
            @endif
            <div class="dp-sec">
                <h3>Status pengerjaan</h3>
                <span>Diperbarui {{ $order->updated_at->copy()->locale('id')->diffForHumans() }}</span>
            </div>
            <div class="do-track">
                @if ($order->status_pesanan === 'Dibatalkan')
                    <div class="rw-cancel"><i class="bi bi-x-circle"></i> Pesanan ini dibatalkan. Pembayaran tidak tersedia.</div>
                @else
                    <ol class="rw-steps">
                        @foreach ($tahap as $t)
                            <li class="step {{ $t['state'] }}">
                                <span class="dot-c">
                                    @if ($t['state'] === 'done' || ($t['state'] === 'active' && $t['no'] === 1))
                                        <i class="bi bi-check-lg"></i>
                                    @elseif ($t['state'] === 'active')
                                        <i class="bi bi-arrow-repeat"></i>
                                    @else
                                        {{ $t['no'] }}
                                    @endif
                                </span>
                                <b>{{ $t['no'] }}. {{ $t['judul'] }}</b>
                                <small>{{ $t['sub'] }}</small>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div class="dp-admin">
                <div class="dp-admin-t"><i class="bi bi-headset"></i> PESAN DARI ADMIN FABRIKASI</div>
                <p>&ldquo;{{ $pesanAdmin }}&rdquo;</p>
                <div class="dp-admin-f">
                    <span>Diperbarui oleh {{ $namaAdmin }}</span>
                    <span>{{ $diperbarui }}</span>
                </div>
            </div>
        </section>

        {{-- Kanan: rincian penawaran --}}
        <aside>
            <section class="dp-card dp-right">
                <div class="dp-rt">
                    <h2>Penawaran admin</h2>
                    <span class="dp-av {{ $tawar ? '' : 'wait' }}"><i class="dot"></i> {{ $tawar ? 'Penawaran Tersedia' : 'Menunggu Penawaran' }}</span>
                </div>

                @if ($tawar)
                    <div class="dp-row"><span>Harga produk ({{ $unit }} unit custom)</span><b>{{ $rp($hargaProduk) }}</b></div>
                    @if ($ongkir > 0)
                        <div class="dp-row"><span>Ongkos kirim &amp; handling lokal <i class="bi bi-truck"></i></span><b>{{ $rp($ongkir) }}</b></div>
                    @endif
                    @if ($tawar->harga_tawar)
                        <div class="dp-row"><span>Tawaran Anda</span><b>{{ $rp($tawar->harga_tawar) }}</b></div>
                    @endif

                    <div class="dp-total">
                        <small>TOTAL PEMBAYARAN</small>
                        <div class="amt">{{ $rp($total) }}</div>
                        <p>Estimasi pengerjaan: {{ $tawar->estimasi_pengerjaan }}</p>
                    </div>
                @else
                    <div class="dp-empty">
                        <i class="bi bi-hourglass-split"></i>
                        <p>Admin sedang menyiapkan penawaran harga untuk pengajuan Anda. Rincian biaya akan muncul di sini.</p>
                    </div>
                @endif

                {{-- Aksi setujui / tolak / tawar menyusul (butuh alur pembayaran Midtrans) --}}
                @if ($bisaTanggapi)
                    <button type="button" class="btn btn-navy dp-btn" id="bukaTanggapan"><i class="bi bi-chat-square-dots"></i> Tanggapi penawaran</button>
                @elseif ($perluBayar)
                    <form method="POST" action="{{ route('pembayaran.lanjut', $order->id_pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-navy dp-btn"><i class="bi bi-credit-card"></i> Bayar sekarang</button>
                    </form>
                @else
                    <span class="btn btn-navy dp-btn disabled"><i class="bi bi-chat-square-dots"></i> Tanggapi penawaran</span>
                @endif

                @if ($sedangDitinjau)
                    <div class="dp-info"><i class="bi bi-hourglass-split"></i> Tawaran Anda sedang ditinjau admin. Kami akan memperbarui halaman ini setelah ada keputusan.</div>
                @endif
                <a href="{{ route('riwayat.index') }}" class="btn dp-btn-soft"><i class="bi bi-arrow-left"></i> Kembali ke riwayat</a>

                <div class="dp-help">
                    <span><i class="bi bi-question-circle"></i> Butuh klarifikasi teknis?</span>
                    @if ($wa)
                        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo Modern 2, saya ingin bertanya tentang pengajuan ' . $kode . '.') }}" target="_blank" rel="noopener">Konsultasi WhatsApp <i class="bi bi-box-arrow-up-right"></i></a>
                    @endif
                </div>
            </section>

            <div class="dp-assure">
                <div><i class="bi bi-lock"></i><b>Rekening Escrow</b><small>Dana Aman 100%</small></div>
                <div><i class="bi bi-gear-wide-connected"></i><b>Presisi Mesin CNC</b><small>Hasil Rapi &amp; Pas</small></div>
                <div><i class="bi bi-shield-check"></i><b>Garansi Instalasi</b><small>3 Bulan Layanan</small></div>
            </div>
        </aside>
    </div>
</div>
@if ($bisaTanggapi)
<dialog id="modalTanggapan" class="dp-modal">
    <div class="dp-mh">
        <div>
            <small>TANGGAPAN PELANGGAN</small>
            <h2>Tanggapi Penawaran</h2>
            <p>Penawaran admin {{ $rp($hargaProduk) }} &middot; estimasi {{ $tawar->estimasi_pengerjaan }}. Pilih tanggapan Anda.</p>
        </div>
        <button type="button" class="dp-x" data-tutup aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </div>

    <div class="dp-mb">
        <form method="POST" action="{{ route('penawaran.setujui', $order->id_pesanan) }}" class="dp-opt">
            @csrf
            <div>
                <b><i class="bi bi-check-circle" style="color:#16a34a"></i> Setujui penawaran</b>
                <p>Harga dan estimasi disetujui. Pesanan lanjut ke pembayaran penuh lewat Midtrans.</p>
            </div>
            <button type="submit" class="btn btn-navy">Setujui</button>
        </form>

        <form method="POST" action="{{ route('penawaran.tawar', $order->id_pesanan) }}" class="dp-opt">
            @csrf
            <div style="flex:1">
                <b><i class="bi bi-arrow-left-right" style="color:var(--blue)"></i> Ajukan harga tawar</b>
                <p>Masukkan harga yang Anda inginkan. Admin akan meninjau tawaran Anda.</p>
                <div class="dp-inp">
                    <span>Rp</span>
                    <input type="number" name="harga_tawar" min="1" step="1" value="{{ old('harga_tawar') }}" placeholder="contoh: 500000" required>
                </div>
                @error('harga_tawar')<div class="err">{{ ucfirst($message) }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-soft">Kirim tawaran</button>
        </form>

        <form method="POST" action="{{ route('penawaran.tolak', $order->id_pesanan) }}" class="dp-opt"
              onsubmit="return confirm('Tolak penawaran? Pesanan akan dibatalkan.')">
            @csrf
            <div>
                <b><i class="bi bi-x-circle" style="color:#dc2626"></i> Tolak penawaran</b>
                <p>Pesanan dibatalkan dan pembayaran tidak tersedia.</p>
            </div>
            <button type="submit" class="btn btn-no">Tolak</button>
        </form>
    </div>
</dialog>

@push('scripts')
<script>
    const modalT = document.getElementById('modalTanggapan');
    document.getElementById('bukaTanggapan')?.addEventListener('click', () => modalT.showModal());
    modalT.querySelectorAll('[data-tutup]').forEach(b => b.addEventListener('click', () => modalT.close()));
    modalT.addEventListener('click', e => { if (e.target === modalT) modalT.close(); });
    @if ($errors->has('harga_tawar')) modalT.showModal(); @endif
</script>
@endpush
@endif
@else
    {{-- tampilPesanError(pesan_error) --}}
    <div class="wrap">
        <div class="empty">
            <i class="bi bi-receipt"></i>
            <h3>{{ ucfirst($pesan_error) }}</h3>
            <p>Pesanan yang Anda cari tidak ada atau bukan pesanan kustom.</p>
            <a href="{{ route('riwayat.index') }}" class="btn btn-primary">Kembali ke Riwayat</a>
        </div>
    </div>
@endif
@endsection