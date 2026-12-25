<?php

namespace App\Service;

use App\Models\Pesanan;
use App\Models\Transaksi;
use Midtrans\Config;
use Midtrans\Transaction;

class PembayaranService
{
    private const FINAL = ['settlement', 'capture', 'expire', 'cancel', 'deny', 'failure'];

    // Menyamakan transaksi pesanan yang belum final dengan Midtrans.
    // Mengembalikan true bila pesanan berubah menjadi "Sudah Dibayar".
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
            $s = $this->ambilStatus($trx->order_id_midtrans);

            if ($s && $this->terapkan($trx, $s)) {
                $dibayar = true;
            }
        }

        return $dibayar;
    }

    // Status transaksi langsung dari Midtrans. Null bila belum tercatat di Midtrans atau gagal dihubungi.
    public function ambilStatus(string $orderId): ?object
    {
        $this->atur();

        try {
            return (object) Transaction::status($orderId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    // Menyimpan status dari Midtrans ke transaksi. Pesanan menjadi "Sudah Dibayar" bila lunas.
    // Mengembalikan true bila transaksi lunas.
    public function terapkan(Transaksi $trx, object $s): bool
    {
        $status = $s->transaction_status ?? null;

        if (! $status) {
            return false;
        }

        $trx->update([
            'status_pembayaran' => $status,
            'metode_pembayaran' => $s->payment_type ?? $trx->metode_pembayaran,
            'jumlah_bayar' => isset($s->gross_amount) ? (float) $s->gross_amount : $trx->jumlah_bayar,
        ]);

        $lunas = $status === 'settlement'
            || ($status === 'capture' && ($s->fraud_status ?? 'accept') === 'accept');

        if ($lunas) {
            $pesanan = $trx->pesanan;

            if ($pesanan && $pesanan->status_pesanan === 'Menunggu Pembayaran') {
                $pesanan->update(['status_pesanan' => 'Sudah Dibayar']);
            }
        }

        return $lunas;
    }

    // Memeriksa transaksi berstatus pending ke Midtrans. Mengembalikan [jumlah dicek, jumlah berubah].
    public function sinkronTransaksiMenunggu(int $batas = 30): array
    {
        $dicek = 0;
        $berubah = 0;

        $daftar = Transaksi::where('status_pembayaran', 'pending')
            ->orderByDesc('id_transaksi')
            ->limit($batas)
            ->get();

        foreach ($daftar as $trx) {
            $s = $this->ambilStatus($trx->order_id_midtrans);

            if (! $s) {
                continue;
            }

            $dicek++;
            $lama = $trx->status_pembayaran;
            $this->terapkan($trx, $s);

            if ($trx->fresh()->status_pembayaran !== $lama) {
                $berubah++;
            }
        }

        return [$dicek, $berubah];
    }

    // Konfigurasi dibaca dari config/services.php (yang bersumber dari .env)
    public function konfig(): array
    {
        return [
            'server_key' => config('services.midtrans.server_key'),
            'client_key' => config('services.midtrans.client_key'),
            'is_production' => filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN),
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
