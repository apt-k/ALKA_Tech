<?php

namespace App\Service;

use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Midtrans\Config;
use Midtrans\Transaction;
use Midtrans\Snap;

class PembayaranService
{
    private const FINAL = [
        'settlement',
        'capture',
        'expire',
        'cancel',
        'deny',
        'failure',
    ];

    private const STATUS_LUNAS = [
        'settlement',
        'capture',
        'berhasil',
    ];

    // Sinkronisasi transaksi pesanan dengan Midtrans.
    public function sinkron(Pesanan $pesanan): bool
    {
        if ($pesanan->status_pesanan !== 'Menunggu Pembayaran') {
            return false;
        }

        $transaksi = $pesanan->transaksi()
            ->whereNotIn('status_pembayaran', self::FINAL)
            ->orderByDesc('id_transaksi')
            ->get();

        $dibayar = false;

        foreach ($transaksi as $trx) {
            $s = $this->ambilStatus(
                $trx->order_id_midtrans
            );

            if ($s && $this->terapkan($trx, $s)) {
                $dibayar = true;
            }
        }

        return $dibayar;
    }

    // Mengambil status transaksi langsung dari Midtrans.
    public function ambilStatus(string $orderId): ?object
    {
        $this->atur();

        try {
            return (object) Transaction::status($orderId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    // Menyimpan status pembayaran dari Midtrans.
    public function terapkan(
        Transaksi $trx,
        object $s
    ): bool {
        $status = $s->transaction_status ?? null;

        if (! $status) {
            return false;
        }

        $trx->update([
            'status_pembayaran' => $status,

            'metode_pembayaran' =>
                $s->payment_type ?? $trx->metode_pembayaran,

            'jumlah_bayar' => isset($s->gross_amount)
                ? (float) $s->gross_amount
                : $trx->jumlah_bayar,
        ]);

        $lunas = $status === 'settlement'
            || (
                $status === 'capture'
                && ($s->fraud_status ?? 'accept') === 'accept'
            );

        if ($lunas) {
            $pesanan = $trx->pesanan;

            if (
                $pesanan
                && $pesanan->status_pesanan === 'Menunggu Pembayaran'
            ) {
                $pesanan->update([
                    'status_pesanan' => 'Sudah Dibayar',
                ]);
            }
        }

        return $lunas;
    }

    // Memeriksa seluruh transaksi yang masih pending.
    public function sinkronTransaksiMenunggu(
        int $batas = 30
    ): array {
        $dicek = 0;
        $berubah = 0;

        $daftar = Transaksi::where(
            'status_pembayaran',
            'pending'
        )
            ->orderByDesc('id_transaksi')
            ->limit($batas)
            ->get();

        foreach ($daftar as $trx) {
            $s = $this->ambilStatus(
                $trx->order_id_midtrans
            );

            if (! $s) {
                continue;
            }

            $dicek++;

            $lama = $trx->status_pembayaran;

            $this->terapkan($trx, $s);

            if (
                $trx->fresh()->status_pembayaran !== $lama
            ) {
                $berubah++;
            }
        }

        return [$dicek, $berubah];
    }

    // ==================================================
    // PEMBATALAN PEMBAYARAN OLEH ADMIN
    // ==================================================

    public function batalkanPembayaran(
        Pesanan $pesanan
    ): array {
        $daftar = $pesanan->transaksi()
            ->orderByDesc('id_transaksi')
            ->get();

        // Pesanan belum memiliki transaksi.
        if ($daftar->isEmpty()) {
            return [
                true,
                'Pesanan belum memiliki tagihan pembayaran.',
            ];
        }

        // Jangan membatalkan pembayaran yang sudah berhasil.
        foreach ($daftar as $trx) {
            if (in_array(
                $trx->status_pembayaran,
                self::STATUS_LUNAS,
                true
            )) {
                return [
                    false,
                    'Pesanan sudah memiliki pembayaran berhasil dan tidak dapat dibatalkan melalui proses ini.',
                ];
            }
        }

        $statusGateway = [];

        // Memeriksa semua transaksi terlebih dahulu
        // sebelum melakukan pembatalan tagihan.
        foreach ($daftar as $trx) {
            $status = $this->statusUntukPembatalan($trx);

            if ($status === null) {
                return [
                    false,
                    'Status pembayaran tidak dapat dipastikan. Periksa koneksi Midtrans dan coba kembali.',
                ];
            }

            $statusGateway[$trx->id_transaksi] = $status;

            // Transaksi belum tercatat pada Core API.
            if ($status->belum_tercatat ?? false) {

                // Jika sebelumnya sudah mempunyai metode pembayaran,
                // respons 404 tidak langsung dianggap aman.
                if (! empty($trx->metode_pembayaran)) {
                    return [
                        false,
                        'Status salah satu tagihan tidak dapat dipastikan. Periksa transaksi pada dashboard Midtrans.',
                    ];
                }

                continue;
            }

            $statusSekarang = $status->transaction_status;

            // Simpan status asli dari Midtrans.
            $this->terapkan($trx, $status);

            // Pembayaran berhasil atau sedang diotorisasi
            // tidak boleh dibatalkan dengan mekanisme ini.
            if (! in_array(
                $statusSekarang,
                [
                    'pending',
                    'cancel',
                    'expire',
                    'deny',
                    'failure',
                ],
                true
            )) {
                return [
                    false,
                    'Pembayaran sudah berhasil atau memerlukan pemeriksaan lebih lanjut.',
                ];
            }

            if (
                $statusSekarang === 'pending'
                && ($status->fraud_status ?? '') === 'challenge'
            ) {
                return [
                    false,
                    'Pembayaran sedang dalam pemeriksaan Midtrans.',
                ];
            }
        }

        // Membatalkan tagihan yang masih dapat dibayar.
        foreach ($daftar as $trx) {
            $status = $statusGateway[$trx->id_transaksi];

            // Periksa kembali status sebelum pembatalan.
            $status = $this->statusUntukPembatalan($trx);

            if ($status === null) {
                return [
                    false,
                    'Pembatalan belum dapat dikonfirmasi. Silakan coba kembali.',
                ];
            }

            // Pelanggan belum memilih metode pembayaran.
            if ($status->belum_tercatat ?? false) {

                if (! empty($trx->metode_pembayaran)) {
                    return [
                        false,
                        'Status tagihan tidak dapat dipastikan.',
                    ];
                }

                if (! $this->batalkanSesiSnap($trx, true)) {
                    return [
                        false,
                        'Sesi pembayaran Snap belum berhasil dihentikan. Silakan periksa kembali status pembayaran.',
                    ];
                }

                // Pastikan tidak ada pembayaran yang muncul
                // ketika sesi Snap sedang dibatalkan.
                $statusAkhir = $this->statusUntukPembatalan($trx);

                if ($statusAkhir === null) {
                    return [
                        false,
                        'Status akhir pembayaran belum dapat dipastikan.',
                    ];
                }

                if ($statusAkhir->belum_tercatat ?? false) {

                    // Sesi Snap berhasil ditutup dan pelanggan
                    // belum pernah memilih metode pembayaran.
                    $trx->update([
                        'status_pembayaran' => 'cancel',
                    ]);

                    continue;
                }

                $this->terapkan($trx, $statusAkhir);

                if (in_array(
                    $statusAkhir->transaction_status,
                    ['cancel', 'expire', 'deny', 'failure'],
                    true
                )) {
                    continue;
                }

                return [
                    false,
                    'Status pembayaran berubah saat pembatalan. Silakan periksa kembali.',
                ];
            }

            $statusSekarang = $status->transaction_status;

            // Transaksi sudah kedaluwarsa atau dibatalkan.
            // Status asli tetap dipertahankan.
            if (in_array(
                $statusSekarang,
                ['cancel', 'expire'],
                true
            )) {
                $this->terapkan($trx, $status);

                continue;
            }

            // Transaksi gagal masih mungkin memiliki
            // sesi Snap yang dapat digunakan kembali.
            if (in_array(
                $statusSekarang,
                ['deny', 'failure'],
                true
            )) {
                $this->terapkan($trx, $status);

                if (! $this->batalkanSesiSnap($trx, false)) {
                    return [
                        false,
                        'Sesi pembayaran yang gagal belum dapat dipastikan tertutup. Periksa sesi pada Midtrans.',
                    ];
                }

                $statusAkhir = $this->statusUntukPembatalan($trx);

                if ($statusAkhir === null) {
                    return [
                        false,
                        'Status akhir pembayaran belum dapat dipastikan.',
                    ];
                }

                if ($statusAkhir->belum_tercatat ?? false) {
                    continue;
                }

                $this->terapkan($trx, $statusAkhir);

                if (in_array(
                    $statusAkhir->transaction_status,
                    ['cancel', 'expire', 'deny', 'failure'],
                    true
                )) {
                    continue;
                }

                return [
                    false,
                    'Status pembayaran berubah saat pembatalan.',
                ];
            }

            // Tagihan aktif yang masih menunggu pembayaran.
            if (
                $statusSekarang === 'pending'
                && ($status->fraud_status ?? '') !== 'challenge'
            ) {
                try {
                    $this->httpMidtrans()->post(
                        $this->urlCore()
                        . '/'
                        . rawurlencode($trx->order_id_midtrans)
                        . '/cancel'
                    );
                } catch (\Throwable $e) {
                    report($e);
                }

                // Memastikan hasil pembatalan dari Midtrans.
                $statusAkhir = $this->statusUntukPembatalan($trx);

                if (
                    $statusAkhir === null
                    || ($statusAkhir->belum_tercatat ?? false)
                ) {
                    return [
                        false,
                        'Pembatalan tagihan belum dapat dikonfirmasi oleh Midtrans.',
                    ];
                }

                $this->terapkan($trx, $statusAkhir);

                if (in_array(
                    $statusAkhir->transaction_status,
                    ['cancel', 'expire'],
                    true
                )) {
                    continue;
                }

                return [
                    false,
                    'Tagihan belum berhasil dibatalkan. Periksa status pembayaran terbaru.',
                ];
            }

            // Mencegah pembatalan jika status pembayaran
            // berubah menjadi berhasil selama proses.
            $this->terapkan($trx, $status);

            return [
                false,
                'Pembayaran tidak dapat dibatalkan pada status saat ini.',
            ];
        }

        // Pemeriksaan terakhir sebelum pesanan dibatalkan.
        if ($pesanan->transaksi()
            ->whereIn('status_pembayaran', self::STATUS_LUNAS)
            ->exists()
        ) {
            return [
                false,
                'Pesanan sudah memiliki pembayaran berhasil.',
            ];
        }

        return [
            true,
            'Seluruh tagihan aktif berhasil dihentikan.',
        ];
    }

    // ==================================================
    // MEMERIKSA STATUS KHUSUS UNTUK PEMBATALAN
    // ==================================================

    private function statusUntukPembatalan(
        Transaksi $trx
    ): ?object {
        try {
            $response = $this->httpMidtrans()->get(
                $this->urlCore()
                . '/'
                . rawurlencode($trx->order_id_midtrans)
                . '/status'
            );

            $data = $response->json();

            if (! is_array($data)) {
                return null;
            }

            // Midtrans mengembalikan 404 apabila transaksi
            // belum tercatat pada Core API.
            if (
                (string) ($data['status_code'] ?? '') === '404'
                && (
                    $response->status() === 404
                    || $response->successful()
                )
            ) {
                return (object) [
                    'belum_tercatat' => true,
                ];
            }

            if (! $response->successful()) {
                return null;
            }

            if (
                empty($data['transaction_status'])
                || ($data['order_id'] ?? null)
                    !== $trx->order_id_midtrans
            ) {
                return null;
            }

            // Memastikan nominal transaksi sesuai.
            if (
                ! isset($data['gross_amount'])
                || ! is_numeric($data['gross_amount'])
                || abs(
                    (float) $data['gross_amount']
                    - (float) $trx->jumlah_bayar
                ) > 0.01
            ) {
                return null;
            }

            return (object) $data;

        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    // ==================================================
    // MEMBATALKAN SESI SNAP
    // ==================================================

    private function batalkanSesiSnap(
        Transaksi $trx,
        bool $bolehBuatUlang
    ): bool {
        try {
            $konfig = $this->konfig();

            $lingkungan = $konfig['is_production']
                ? 'production'
                : 'sandbox';

            $cacheKey = 'midtrans-token-'
                . $lingkungan
                . '-'
                . $trx->order_id_midtrans;

            $token = Cache::store('file')->get($cacheKey);

            // Jika metode pembayaran belum pernah dipilih,
            // token dapat diterbitkan ulang menggunakan
            // order ID yang sama untuk menonaktifkan token lama.
            if ($bolehBuatUlang) {

                $this->atur();

                $token = Snap::getSnapToken([
                    'transaction_details' => [
                        'order_id' => $trx->order_id_midtrans,
                        'gross_amount' => (int) round(
                            (float) $trx->jumlah_bayar
                        ),
                    ],
                ]);

                Cache::store('file')->put(
                    $cacheKey,
                    $token,
                    now()->addHours(24)
                );
            }

            if (! is_string($token) || $token === '') {
                return false;
            }

            $response = $this->httpMidtrans()->post(
                $this->urlSnap()
                . '/'
                . rawurlencode($token)
                . '/cancel'
            );

            $data = $response->json();

            if (! is_array($data)) {
                return false;
            }

            $sudahDibatalkan = (
                $response->successful()
                && ! empty($data['canceled_at'])
            ) || (
                in_array(
                    $response->status(),
                    [200, 400, 409, 422],
                    true
                )
                && in_array(
                    'token already canceled',
                    (array) ($data['error_messages'] ?? []),
                    true
                )
            );

            if ($sudahDibatalkan) {
                Cache::store('file')->forget($cacheKey);

                return true;
            }

            return false;

        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    // ==================================================
    // KONFIGURASI API MIDTRANS
    // ==================================================

    private function httpMidtrans()
    {
        $konfig = $this->konfig();

        if (empty($konfig['server_key'])) {
            throw new \RuntimeException(
                'Server Key Midtrans belum dikonfigurasi.'
            );
        }

        return Http::withBasicAuth(
            $konfig['server_key'],
            ''
        )
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15);
    }

    private function urlCore(): string
    {
        return $this->konfig()['is_production']
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    private function urlSnap(): string
    {
        return $this->konfig()['is_production']
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    // Konfigurasi dibaca dari config/services.php.
    public function konfig(): array
    {
        return [
            'server_key' => config(
                'services.midtrans.server_key'
            ),

            'client_key' => config(
                'services.midtrans.client_key'
            ),

            'is_production' => filter_var(
                config(
                    'services.midtrans.is_production',
                    false
                ),
                FILTER_VALIDATE_BOOLEAN
            ),
        ];
    }

    public function atur(): void
    {
        $k = $this->konfig();

        Config::$serverKey = $k['server_key'];

        Config::$isProduction = $k['is_production'];

        Config::$isSanitized = true;

        Config::$is3ds = true;
    }
}