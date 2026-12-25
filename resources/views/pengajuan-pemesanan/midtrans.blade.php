@extends('layouts.app')

@section('title', 'Pengajuan Pemesanan')

@section('content')

<div class="wrap midtrans-page">

    <div class="midtrans-card">

        <div class="midtrans-icon">
            <i class="bi bi-shield-lock"></i>
        </div>

        <span class="midtrans-label">
            ALKA TECH SECURE PAYMENT
        </span>

        <h1>Pengajuan Pemesanan Berhasil</h1>

        <p>
            Pesanan kamu sudah tercatat. Lanjutkan pembayaran
            melalui Midtrans untuk menyelesaikan proses transaksi.
        </p>


        <div class="midtrans-order-info">

            <div>
                <span>Nomor Pesanan</span>

                <strong>
                    #{{ $pesanan->id_pesanan }}
                </strong>
            </div>

            <div>
                <span>Total Pembayaran</span>

                <strong>
                    Rp {{ number_format((float) $pesanan->total_harga + (float) $pesanan->ongkir, 0, ',', '.') }}
                </strong>
            </div>

        </div>


        <div id="midtransMessage" class="midtrans-message">
            Klik tombol di bawah untuk membuka halaman pembayaran.
        </div>


        <button
            type="button"
            class="midtrans-button"
            id="openMidtrans"
        >
            <i class="bi bi-lock"></i>
            Buka Pembayaran Midtrans
            <i class="bi bi-arrow-right"></i>
        </button>


        <a
            href="{{ route('katalog.index') }}"
            class="midtrans-back"
        >
            Kembali ke Katalog
        </a>

        <small>
            Pembayaran diamankan oleh Midtrans.
            Status transaksi akan diperbarui melalui notifikasi pembayaran.
        </small>

    </div>

</div>

@endsection


@push('styles')
<style>
.midtrans-page {
    display: grid;
    place-items: center;
    min-height: 650px;
    padding-top: 35px;
    padding-bottom: 35px;
}

.midtrans-card {
    width: 100%;
    max-width: 530px;
    padding: 35px;
    background: white;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 5px 25px rgba(13,31,69,.07);
}

.midtrans-icon {
    width: 65px;
    height: 65px;
    display: grid;
    place-items: center;
    margin: 0 auto 15px;
    background: #e9edff;
    color: var(--navy);
    border-radius: 50%;
    font-size: 27px;
}

.midtrans-label {
    color: #1760c5;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .08em;
}

.midtrans-card h1 {
    margin: 8px 0;
    font-size: 24px;
    font-weight: 800;
}

.midtrans-card > p {
    color: #6c778b;
    font-size: 12px;
    line-height: 1.7;
}

.midtrans-order-info {
    margin: 22px 0;
    padding: 16px;
    background: #f0f2ff;
    border-radius: 9px;
    text-align: left;
}

.midtrans-order-info > div {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 5px 0;
}

.midtrans-order-info span {
    color: #667085;
    font-size: 11px;
}

.midtrans-order-info strong {
    color: var(--navy);
    font-size: 12px;
}

.midtrans-message {
    min-height: 35px;
    margin-bottom: 12px;
    color: #667085;
    font-size: 11px;
}

.midtrans-button {
    width: 100%;
    min-height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    border: 0;
    border-radius: 9px;
    background: var(--navy);
    color: white;
    font-weight: 800;
    font-family: inherit;
    font-size: 12px;
    cursor: pointer;
}

.midtrans-button:hover {
    background: #1a376b;
}

.midtrans-back {
    display: block;
    margin: 16px 0;
    color: #1760c5;
    font-size: 11px;
    font-weight: 700;
}

.midtrans-card > small {
    display: block;
    color: #8a94a7;
    font-size: 10px;
    line-height: 1.6;
}

@media(max-width: 500px) {
    .midtrans-card {
        padding: 23px 17px;
    }
}
</style>
@endpush


@push('scripts')

<script
    src="{{ $snapJsUrl }}"
    data-client-key="{{ $clientKey }}">
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const button = document.getElementById('openMidtrans');
    const message = document.getElementById('midtransMessage');

    const snapToken = @json($snapToken);
    const sinkronUrl = @json(route('pembayaran.sinkron', $pesanan
        ->id_pesanan));
    const riwayatUrl = @json(route('riwayat.index'));
    async function sinkronLaluPindah() {
        try {
            await fetch(sinkronUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
        } catch (e) {}

        window.location.href = riwayatUrl;
    }

    function bukaPembayaran() {

        if (!window.snap) {
            message.textContent =
                'Midtrans belum berhasil dimuat. Periksa koneksi internet dan konfigurasi Client Key.';
            return;
        }

        window.snap.pay(snapToken, {

            onSuccess: function () {
                message.textContent = 'Pembayaran berhasil. Memperbarui status pesanan...';
                sinkronLaluPindah();
            },

            onPending: function () {
                message.textContent = 'Pembayaran menunggu penyelesaian. Mengalihkan ke riwayat pesanan...';
                sinkronLaluPindah();
            },

            onError: function () {
                message.textContent = 'Pembayaran mengalami kendala. Silakan coba kembali.';
            },

            onClose: function () {
                message.textContent =
                    'Popup pembayaran ditutup. Kamu masih bisa membuka pembayaran kembali.';
            }

        });
    }

    button.addEventListener('click', bukaPembayaran);

    // Mencoba membuka popup secara otomatis setelah halaman dimuat
    setTimeout(bukaPembayaran, 500);

});
</script>

@endpush