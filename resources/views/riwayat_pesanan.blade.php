@extends('layouts.app')
@section('title', 'Riwayat Pesanan')

@section('content')
<link rel="stylesheet" href="{{ asset('css/riwayat.css') }}">
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $usaha = \App\Models\TentangUsaha::first();
    $wa = preg_replace('/\D+/', '', (string) $usaha?->no_telepon);
    if ($wa !== '' && str_starts_with($wa, '0')) {
        $wa = '62' . substr($wa, 1);
    }
@endphp

<div class="wrap">
    <section class="rw-head">
        <div class="eyebrow"><i class="dot"></i> Portal Pelanggan · Tracking Fabrikasi</div>
        <h1>Riwayat Pesanan</h1>
        <p>Pantau status pengerjaan fabrikasi mebel aluminium &amp; kaca standar maupun pesanan kustom Anda secara presisi dan transparan.</p>
    </section>

    <div class="rw-tabs">
        @foreach ($tabs as $kunci => $tab)
            <a href="{{ route('riwayat.index', $kunci === 'semua' ? [] : ['status' => $kunci]) }}"
               class="rw-tab {{ $tabAktif === $kunci ? 'on' : '' }} {{ $tab['jumlah'] === 0 ? 'zero' : '' }}">
                {{ $tab['label'] }} <span>{{ $tab['jumlah'] }}</span>
            </a>
        @endforeach
    </div>

    @if (isset($pesan_error))
        {{-- tampilPesanError(pesan_error) --}}
        <div class="empty">
            <i class="bi bi-receipt"></i>
            <h3>{{ ucfirst($pesan_error) }}</h3>
            <p>Pesanan yang Anda buat akan muncul di sini.</p>
            <a href="{{ route('katalog.index') }}" class="btn btn-primary">Lihat Katalog Produk</a>
        </div>
    @elseif ($orders->isEmpty())
        <div class="empty">
            <i class="bi bi-inbox"></i>
            <h3>Belum ada pesanan pada status ini</h3>
            <a href="{{ route('riwayat.index') }}" class="btn btn-primary">Lihat Semua Pesanan</a>
        </div>
    @else
        @foreach ($orders as $order)
            @php
                $kustom = $order->jenis_pesanan === 'Kustom';
                [$teksStatus, $kelasStatus, $ikonStatus] = $order->badgeStatus();
                $k = $order->kustomisasi;
                $detail = $order->detailPesanan->first();
                $produk = $kustom ? $k?->produk : $detail?->produk;
                $jumlahUnit = (int) $order->detailPesanan->sum('jumlah');
                $kode = $order->nomorPesanan();
                $tanggal = $order->tanggal_pesanan->copy()->locale('id')->translatedFormat('d M Y');
                $total = (float) $order->total_harga + (float) $order->ongkir;
                $tahap = $order->tahapPelacakan();

                if ($kustom) {
                    $spesifikasi = collect([
                        $k?->ukuran ? 'Ukuran ' . $k->ukuran : null,
                        $k?->model,
                        $k?->warna ? 'Warna ' . $k->warna : null,
                    ])->filter()->implode(' · ');
                } else {
                    $spesifikasi = collect([
                        $produk?->ukuran ? 'Ukuran ' . $produk->ukuran : null,
                        $jumlahUnit ? $jumlahUnit . ' Unit' : null,
                        $produk?->model,
                        $produk?->warna ? 'Finish ' . $produk->warna : null,
                    ])->filter()->implode(' · ');
                }
            @endphp

            <article class="rw-card">
                <div class="rw-top">
                    <div class="rw-top-l">
                        <span class="rw-code {{ $kustom ? 'kustom' : '' }}">
                            <i class="bi {{ $kustom ? 'bi-rulers' : 'bi-qr-code' }}"></i>
                            {{ $kode }} · {{ $kustom ? 'Produk Kustom' : 'Produk Standar' }}
                        </span>
                        <span class="rw-date"><i class="bi bi-calendar3"></i> {{ $tanggal }}</span>
                    </div>
                    <span class="rw-st {{ $kelasStatus }}"><i class="bi {{ $ikonStatus }}"></i> {{ $teksStatus }}</span>
                </div>

                <div class="rw-body">
                    <div class="rw-img">
                        @if ($produk?->foto_url)
                            <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}">
                        @else
                            <i class="bi bi-image"></i>
                        @endif
                        @if ($kustom)
                            <span class="rw-tag top">Bespoke</span>
                        @elseif ($jumlahUnit)
                            <span class="rw-tag">{{ $jumlahUnit }} Unit</span>
                        @endif
                    </div>

                    <div>
                        <div class="rw-name">
                            {{ $produk?->nama_produk ?? 'Produk' }}
                            @if ($kustom)<span class="rw-badge-c">Spesifikasi Custom</span>@endif
                        </div>
                        @if ($spesifikasi)
                            <div class="rw-spec">
                                {{ $spesifikasi }}
                                @if ($kustom && $k?->keterangan) · Catatan: {{ $k->keterangan }} @endif
                            </div>
                        @endif
                        @if ($produk?->bahan)
                            <div class="rw-chip"><i class="bi {{ $kustom ? 'bi-sliders' : 'bi-patch-check' }}"></i> {{ $produk->bahan }}</div>
                        @endif

                        @if ($kustom && $order->total_harga === null)
                            <div><span class="rw-note"><i class="bi bi-receipt"></i> Harga mengikuti kesepakatan penawaran.</span></div>
                        @else
                            <div class="rw-total-l">{{ (float) $order->ongkir > 0 ? 'TOTAL + ONGKIR (RP)' : 'TOTAL (RP)' }}</div>
                            <div class="rw-total">{{ $rp($total) }}</div>
                        @endif
                    </div>

                    <div class="rw-actions">
                        <a href="{{ $kustom ? route('riwayat.detail', $order->id_pesanan) : route('riwayat.detail.standar', $order->id_pesanan) }}" class="btn btn-outline"><i class="bi {{ $kustom ? 'bi-rulers' : 'bi-eye' }}"></i> {{ $kustom ? 'Detail kustom' : 'Detail standar' }}</a>

                        @if ($order->status_pesanan === 'Menunggu Pembayaran' && $order->total_harga !== null)
                            <form method="POST" action="{{ route('pembayaran.lanjut', $order->id_pesanan) }}">
                                @csrf
                                <button type="submit" class="btn btn-navy"><i class="bi bi-credit-card"></i> Lanjut pembayaran</button>
                            </form>
                        @elseif ($kustom && $order->penawaran->isNotEmpty() && in_array($order->status_pesanan, ['Penawaran Dikirim', 'Negosiasi']))
                            <a href="{{ route('riwayat.detail', $order->id_pesanan) }}" class="btn btn-navy"><i class="bi bi-file-earmark-text"></i> Lihat penawaran</a>
                        @endif
                    </div>
                </div>

                <div class="rw-track">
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

                    <div class="rw-foot">
                        @if ($kustom)
                            <span><i class="bi bi-info-circle"></i> Jika penawaran ditolak: Dibatalkan (canceled). Pembayaran tidak tersedia.</span>
                            <a href="#">Prosedur Custom <i class="bi bi-box-arrow-up-right"></i></a>
                        @else
                            <span>@if (app()->environment('local'))<i class="bi bi-info-circle"></i> Status pembayaran diperbarui melalui simulasi Midtrans.@endif</span>
                            <a href="#">Panduan Pembayaran <i class="bi bi-arrow-right"></i></a>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    @endif

    <section class="rw-help">
        <span class="ic"><i class="bi bi-headset"></i></span>
        <div>
            <h2>Butuh bantuan dengan pesanan Anda?</h2>
            <p>Konsultasikan penyesuaian ukuran, jadwal instalasi, atau kendala pembayaran dengan tim teknis kami.</p>
        </div>
        @if ($wa)
            <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo ALKA Tech, saya ingin bertanya tentang pesanan saya.') }}"
               target="_blank" rel="noopener" class="btn btn-wa"><i class="bi bi-chat-dots"></i> WhatsApp CS ALKA Tech</a>
        @endif
    </section>
</div>
@endsection