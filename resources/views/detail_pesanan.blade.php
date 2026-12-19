@extends('layouts.app')
@section('title', 'Detail Pesanan')

@section('content')
<link rel="stylesheet" href="{{ asset('css/riwayat.css') }}">
<link rel="stylesheet" href="{{ asset('css/penawaran.css') }}">

@if (isset($order))
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kode = $order->nomorPesanan();
    $tanggal = $order->tanggal_pesanan->copy()->locale('id')->translatedFormat('d F Y, H:i');
    [$teksStatus, $kelasStatus, $ikonStatus] = $order->badgeStatus();

    $items = $order->detailPesanan;
    $jumlahUnit = (int) $items->sum('jumlah');
    $subtotal = $items->sum(fn ($d) => $d->jumlah * $d->harga_satuan);
    $ongkir = (float) $order->ongkir;
    $total = (float) $order->total_harga + $ongkir;

    $trx = $order->transaksiTerbaru();
    $bayar = match ($trx?->status_pembayaran) {
        'settlement', 'capture' => ['Lunas', 'st-ok'],
        'pending' => ['Menunggu Pembayaran', 'st-warn'],
        'expire' => ['Kedaluwarsa', 'st-bad'],
        'cancel', 'deny', 'failure' => ['Gagal / Dibatalkan', 'st-bad'],
        default => ['Belum ada pembayaran', 'st-warn'],
    };
    $perluBayar = $order->status_pesanan === 'Menunggu Pembayaran';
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
        <b>Detail Pesanan</b>
    </nav>

    <header class="dp-head">
        <div>
            <span class="dp-pill"><i class="dot"></i> RINCIAN PESANAN STANDAR</span>
            <h1>Detail Pesanan</h1>
            <p>Kode Pesanan: <b>{{ $kode }}</b> · Dipesan {{ $tanggal }}</p>
        </div>
        <span class="rw-st {{ $kelasStatus }}"><i class="bi {{ $ikonStatus }}"></i> {{ $teksStatus }}</span>
    </header>

    <div class="dp-grid">
        {{-- Kiri: produk, status pengerjaan, pengiriman --}}
        <section class="dp-card dp-left">
            <div class="dp-sec" style="margin-top:0">
                <h3>Produk dipesan</h3>
                <span>{{ $jumlahUnit }} unit</span>
            </div>

            <div class="do-items">
                @forelse ($items as $d)
                    @php
                        $p = $d->produk;
                        $spek = collect([$p?->ukuran, $p?->model, $p?->warna])->filter()->implode(' · ');
                    @endphp
                    <div class="do-item">
                        <div class="do-img">
                            @if ($p?->foto_url)
                                <img src="{{ $p->foto_url }}" alt="{{ $p->nama_produk }}">
                            @else
                                <i class="bi bi-image"></i>
                            @endif
                        </div>
                        <div class="do-info">
                            <b>{{ $p?->nama_produk ?? 'Produk' }}</b>
                            @if ($spek)<small>{{ $spek }}</small>@endif
                            @if ($p?->bahan)<small>{{ $p->bahan }}</small>@endif
                        </div>
                        <div class="do-sub">
                            {{ $rp($d->jumlah * $d->harga_satuan) }}
                            <small>{{ $d->jumlah }} × {{ $rp($d->harga_satuan) }}</small>
                        </div>
                    </div>
                @empty
                    <div class="do-item"><div class="do-info"><b>Rincian produk belum tersedia.</b></div></div>
                @endforelse
            </div>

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

            <div class="dp-sec">
                <h3>Pengiriman</h3>
                <span>Alamat tujuan</span>
            </div>
            <div class="dp-specs">
                <div><small>NAMA PENERIMA</small><b>{{ $order->nama_penerima }}</b></div>
                <div><small>NOMOR TELEPON</small><b>{{ $order->no_hp }}</b></div>
                <div class="do-wide"><small>ALAMAT</small><b class="do-alamat">{{ $order->alamat }}</b></div>
            </div>
        </section>

        {{-- Kanan: ringkasan pembayaran --}}
        <aside>
            <section class="dp-card dp-right">
                <div class="dp-rt">
                    <h2>Ringkasan pembayaran</h2>
                    <span class="rw-st {{ $bayar[1] }}">{{ $bayar[0] }}</span>
                </div>

                <div class="dp-row"><span>Subtotal produk ({{ $jumlahUnit }} unit)</span><b>{{ $rp($subtotal) }}</b></div>
                @if ($ongkir > 0)
                    <div class="dp-row"><span>Ongkos kirim <i class="bi bi-truck"></i></span><b>{{ $rp($ongkir) }}</b></div>
                @endif

                <div class="dp-total">
                    <small>TOTAL PEMBAYARAN</small>
                    <div class="amt">{{ $rp($total) }}</div>
                </div>

                @if ($trx)
                    <div class="do-trx">
                        <h4>Rincian transaksi</h4>
                        <div class="dp-kv"><span>ID Transaksi</span><b>{{ $trx->order_id_midtrans }}</b></div>
                        <div class="dp-kv"><span>Metode</span><b>{{ $trx->metode_pembayaran ? ucwords(str_replace('_', ' ', $trx->metode_pembayaran)) : 'Belum dipilih' }}</b></div>
                        <div class="dp-kv"><span>Tanggal</span><b>{{ \Illuminate\Support\Carbon::parse($trx->tanggal_transaksi)->locale('id')->translatedFormat('d M Y, H:i') }}</b></div>
                    </div>
                @endif

                @if ($perluBayar)
                    <form method="POST" action="{{ route('pembayaran.lanjut', $order->id_pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-navy dp-btn"><i class="bi bi-credit-card"></i> Lanjut pembayaran</button>
                    </form>
                @endif
                <a href="{{ route('riwayat.index') }}" class="btn dp-btn-soft {{ $perluBayar ? '' : 'first' }}"><i class="bi bi-arrow-left"></i> Kembali ke riwayat</a>

                <div class="dp-help">
                    <span><i class="bi bi-question-circle"></i> Ada kendala dengan pesanan?</span>
                    @if ($wa)
                        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo ALKA Tech, saya ingin bertanya tentang pesanan ' . $kode . '.') }}" target="_blank" rel="noopener">Konsultasi WhatsApp <i class="bi bi-box-arrow-up-right"></i></a>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@else
    {{-- tampilPesanError(pesan_error) --}}
    <div class="wrap">
        <div class="empty">
            <i class="bi bi-receipt"></i>
            <h3>{{ ucfirst($pesan_error) }}</h3>
            <p>Pesanan yang Anda cari tidak ada atau bukan pesanan standar.</p>
            <a href="{{ route('riwayat.index') }}" class="btn btn-primary">Kembali ke Riwayat</a>
        </div>
    </div>
@endif
@endsection