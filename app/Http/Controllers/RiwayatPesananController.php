<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class RiwayatPesananController extends Controller
{
    public function tampilRiwayat(Request $request)
    {
        $semua = Pesanan::ambilRiwayatPesanan(
            Auth::guard('customer')->id()
        );

        $saringan = [
            'semua' => [
                'label' => 'Semua Pesanan',
                'cocok' => fn ($p) => true,
            ],

            'menunggu-pembayaran' => [
                'label' => 'Menunggu Pembayaran',
                'cocok' => fn ($p) =>
                    $p->status_pesanan === 'Menunggu Pembayaran',
            ],

            'sudah-dibayar' => [
                'label' => 'Sudah Dibayar',
                'cocok' => fn ($p) =>
                    in_array($p->status_pesanan, [
                        'Sudah Dibayar',
                        'Diproses',
                        'Dikerjakan',
                        'Dikirim',
                    ]),
            ],

            'kustom-negosiasi' => [
                'label' => 'Kustom Dalam Negosiasi',
                'cocok' => fn ($p) =>
                    $p->jenis_pesanan === 'Kustom'
                    && in_array(
                        $p->status_pesanan,
                        [
                            'Menunggu Penawaran',
                            'Penawaran Dikirim',
                            'Negosiasi',
                        ]
                    ),
            ],

            'selesai' => [
                'label' => 'Selesai',
                'cocok' => fn ($p) =>
                    $p->status_pesanan === 'Selesai',
            ],
        ];

        $tabs = [];

        foreach ($saringan as $kunci => $s) {
            $tabs[$kunci] = [
                'label' => $s['label'],
                'jumlah' => $semua
                    ->filter($s['cocok'])
                    ->count(),
            ];
        }

        $tabAktif = array_key_exists(
            (string) $request->status,
            $saringan
        )
            ? $request->status
            : 'semua';

        if ($semua->isEmpty()) {

            return view('riwayat_pesanan', [
                'tabs' => $tabs,
                'tabAktif' => $tabAktif,
                'pesan_error' => 'belum ada riwayat pesanan',
            ]);
        }

        return view('riwayat_pesanan', [
            'orders' => $semua
                ->filter($saringan[$tabAktif]['cocok'])
                ->values(),

            'tabs' => $tabs,

            'tabAktif' => $tabAktif,
        ]);
    }

    public function tampilDetailKustom($id_pesanan)
    {
        $order = Pesanan::ambilDetailPesanan(
            $id_pesanan,
            Auth::guard('customer')->id()
        );

        if (
            ! $order
            || $order->jenis_pesanan !== 'Kustom'
        ) {
            return response()->view(
                'detail_penawaran',
                [
                    'pesan_error' =>
                        'pesanan kustom tidak ditemukan'
                ],
                404
            );
        }

        return view('detail_penawaran', [
            'order' => $order
        ]);
    }

    public function tampilDetailStandar($id_pesanan)
    {
        $order = Pesanan::ambilDetailPesanan(
            $id_pesanan,
            Auth::guard('customer')->id()
        );

        if (
            ! $order
            || $order->jenis_pesanan !== 'Standar'
        ) {
            return response()->view(
                'detail_pesanan',
                [
                    'pesan_error' =>
                        'pesanan tidak ditemukan'
                ],
                404
            );
        }

        return view('detail_pesanan', [
            'order' => $order
        ]);
    }

    // ===== Pembayaran Midtrans =====

    public function lanjutPembayaran($id_pesanan)
    {
        $customer = Auth::guard('customer')->user();

        $konfig = $this->konfigMidtrans();

        if (
            empty($konfig['server_key'])
            || empty($konfig['client_key'])
        ) {
            return redirect()
                ->route('riwayat.index')
                ->with(
                    'error',
                    'Konfigurasi Midtrans belum lengkap.'
                );
        }

        $this->aturMidtrans($konfig);

        try {

            return DB::transaction(function () use (
                $id_pesanan,
                $customer,
                $konfig
            ) {

                // Mengunci pesanan untuk mencegah
                // pembuatan transaksi secara bersamaan.
                $pesanan = Pesanan::where(
                    'id_pesanan',
                    $id_pesanan
                )
                    ->where(
                        'id_customer',
                        $customer->id_customer
                    )
                    ->lockForUpdate()
                    ->first();

                if (! $pesanan) {
                    abort(404);
                }

                // Hanya pesanan yang menunggu pembayaran
                // dan memiliki harga yang dapat dibayar.
                if (
                    $pesanan->status_pesanan
                        !== 'Menunggu Pembayaran'
                    || $pesanan->total_harga === null
                ) {
                    return redirect()
                        ->route('riwayat.index')
                        ->with(
                            'error',
                            'Pesanan ini tidak dapat dibayar saat ini.'
                        );
                }

                $jumlah = (int) round(
                    (float) $pesanan->total_harga
                    + (float) $pesanan->ongkir
                );

                // Mengambil seluruh transaksi sebelumnya.
                $daftarTransaksi = Transaksi::where(
                    'id_pesanan',
                    $pesanan->id_pesanan
                )
                    ->orderByDesc('id_transaksi')
                    ->get();

                $transaksiAktif = [];

                // Memeriksa pembayaran sebelumnya
                // langsung melalui status Midtrans.
                foreach ($daftarTransaksi as $trx) {

                    $sudahLewatSesi =
                        $this->melewatiMaksimumSesi($trx);

                    $status = $this->ambilStatusMidtrans(
                        $trx->order_id_midtrans,
                        $konfig
                    );

                    // Jika Midtrans tidak dapat dihubungi,
                    // jangan membuat tagihan baru.
                    if (! $status) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Status pembayaran sebelumnya belum dapat diperiksa. Silakan coba kembali.'
                            );
                    }

                    // Status 404 dapat terjadi ketika
                    // pelanggan belum memilih metode bayar.
                    if (
                        (string) ($status->status_code ?? '')
                            === '404'
                        && ! isset($status->transaction_status)
                    ) {

                        // Jangan menganggap transaksi yang
                        // sudah memiliki metode pembayaran
                        // atau tercatat lunas sebagai belum aktif.
                        if (
                            $trx->metode_pembayaran !== null
                            || in_array(
                                $trx->status_pembayaran,
                                [
                                    'settlement',
                                    'capture',
                                    'berhasil',
                                    'refund',
                                    'partial_refund',
                                    'chargeback',
                                    'partial_chargeback',
                                ],
                                true
                            )
                        ) {
                            return redirect()
                                ->route('riwayat.index')
                                ->with(
                                    'error',
                                    'Pembayaran sebelumnya membutuhkan verifikasi admin.'
                                );
                        }

                        // Sesi Snap lama yang sudah melewati
                        // batas maksimum tidak digunakan lagi.
                        // Status transaksi tidak diubah manual.
                        if ($sudahLewatSesi) {
                            continue;
                        }

                        $transaksiAktif[] = [
                            'transaksi' => $trx,
                            'status' => $status,
                            'jenis' => 'belum-pilih',
                        ];

                        continue;
                    }

                    // Sinkronkan status asli dari Midtrans.
                    $valid = $this->simpanStatusMidtrans(
                        $pesanan,
                        $trx,
                        $status
                    );

                    if (! $valid) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Data pembayaran sebelumnya belum dapat diverifikasi. Silakan hubungi admin.'
                            );
                    }

                    $trx->refresh();
                    $pesanan->refresh();

                    // Jika pembayaran sudah berhasil,
                    // tidak perlu membuat transaksi baru.
                    if (
                        $pesanan->status_pesanan
                            === 'Sudah Dibayar'
                    ) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'success',
                                'Pembayaran pesanan sudah berhasil.'
                            );
                    }

                    // Jika ada pembayaran tercatat berhasil,
                    // tetapi status pesanan belum berubah.
                    if (
                        in_array(
                            $trx->status_pembayaran,
                            [
                                'settlement',
                                'capture',
                                'berhasil',
                            ],
                            true
                        )
                    ) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Terdapat pembayaran yang telah tercatat berhasil. Silakan hubungi admin.'
                            );
                    }

                    $statusGateway = strtolower(
                        (string) (
                            $status->transaction_status ?? ''
                        )
                    );

                    // Pembayaran yang sedang diverifikasi
                    // tidak boleh digandakan.
                    if (
                        $statusGateway === 'authorize'
                        || $statusGateway === 'capture'
                        || strtolower(
                            (string) (
                                $status->fraud_status ?? ''
                            )
                        ) === 'challenge'
                    ) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Pembayaran sebelumnya sedang dalam proses verifikasi.'
                            );
                    }

                    // Pengembalian dana memerlukan
                    // pemeriksaan tersendiri oleh admin.
                    if (
                        in_array(
                            $statusGateway,
                            [
                                'refund',
                                'partial_refund',
                                'chargeback',
                                'partial_chargeback',
                            ],
                            true
                        )
                    ) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Status pembayaran sebelumnya membutuhkan pemeriksaan admin.'
                            );
                    }

                    // Transaksi yang sudah berakhir
                    // dapat digantikan transaksi baru.
                    if (
                        in_array(
                            $statusGateway,
                            ['expire', 'cancel'],
                            true
                        )
                    ) {
                        continue;
                    }

                    // Percobaan gagal yang sesi Snap-nya
                    // sudah melewati batas maksimum.
                    if (
                        in_array(
                            $statusGateway,
                            ['deny', 'failure'],
                            true
                        )
                        && $sudahLewatSesi
                    ) {
                        continue;
                    }

                    if (
                        ! in_array(
                            $statusGateway,
                            ['pending', 'deny', 'failure'],
                            true
                        )
                    ) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Status pembayaran sebelumnya belum dapat dipastikan.'
                            );
                    }

                    $transaksiAktif[] = [
                        'transaksi' => $trx,
                        'status' => $status,
                        'jenis' => $statusGateway,
                    ];
                }

                // Jika ada beberapa tagihan lama yang
                // masih berpotensi aktif, jangan menambah
                // tagihan baru lagi.
                if (count($transaksiAktif) > 1) {

                    return redirect()
                        ->route('riwayat.index')
                        ->with(
                            'error',
                            'Terdapat beberapa transaksi pembayaran sebelumnya yang masih perlu diperiksa. Silakan hubungi admin.'
                        );
                }

                $snapToken = null;

                $transaksi = null;

                // Jika sudah ada transaksi sebelumnya.
                if (count($transaksiAktif) === 1) {

                    $dataAktif = $transaksiAktif[0];

                    $transaksi = $dataAktif['transaksi'];

                    $status = $dataAktif['status'];

                    $jenis = $dataAktif['jenis'];

                    // Memastikan nominal pembayaran
                    // sebelumnya masih sesuai.
                    if (
                        abs(
                            (float) $transaksi->jumlah_bayar
                            - $jumlah
                        ) > 0.01
                    ) {
                        return redirect()
                            ->route('riwayat.index')
                            ->with(
                                'error',
                                'Nominal pembayaran sebelumnya berbeda. Silakan hubungi admin.'
                            );
                    }

                    // Tetap menggunakan order ID sebelumnya.
                    $orderId = $transaksi
                        ->order_id_midtrans;

                    // Jika sebelumnya sudah memilih metode
                    // pembayaran, gunakan token yang tersimpan.
                    if ($jenis !== 'belum-pilih') {

                        $snapToken = $this->ambilToken(
                            $orderId,
                            $konfig
                        );
                    }

                    // Jika sudah mempunyai tagihan aktif,
                    // tetapi token lama tidak tersedia,
                    // jangan membuat tagihan kedua.
                    if (
                        $jenis === 'pending'
                        && ! $snapToken
                    ) {

                        $nomorVa =
                            $status->va_numbers[0]->va_number
                            ?? $status->permata_va_number
                            ?? null;

                        $pesan = 'Pembayaran sebelumnya masih aktif. Selesaikan pembayaran menggunakan metode sebelumnya atau tunggu hingga tagihan kedaluwarsa.';

                        if ($nomorVa) {
                            $pesan .= ' Nomor Virtual Account: '
                                . $nomorVa . '.';
                        }

                        return redirect()
                            ->route('riwayat.index')
                            ->with('error', $pesan);
                    }

                } else {

                    // Jika tidak ada transaksi aktif,
                    // buat ID transaksi pembayaran baru.
                    $orderId = 'ALKA-'
                        . $pesanan->id_pesanan
                        . '-'
                        . time()
                        . '-'
                        . Str::random(6);
                }

                // Membuat token apabila belum tersedia.
                if (! $snapToken) {

                    $snapToken = Snap::getSnapToken([

                        'transaction_details' => [
                            'order_id' => $orderId,
                            'gross_amount' => $jumlah,
                        ],

                        'customer_details' => [
                            'first_name' =>
                                $pesanan->nama_penerima,

                            'email' => $customer->email,

                            'phone' => $pesanan->no_hp,
                        ],
                    ]);

                    if ($transaksi) {

                        // Menggunakan transaksi dengan order ID
                        // yang sama, tidak membuat baris tambahan.
                        $transaksi->update([
                            'status_pembayaran' => 'pending',
                            'metode_pembayaran' => null,
                        ]);

                        // Menandai bahwa sesi pembayaran
                        // tersebut telah dibuka kembali.
                        $transaksi->touch();

                    } else {

                        // Transaksi baru hanya dibuat
                        // jika memang tidak ada tagihan aktif.
                        $transaksi = Transaksi::create([
                            'id_pesanan' =>
                                $pesanan->id_pesanan,

                            'order_id_midtrans' => $orderId,

                            'jumlah_bayar' => $jumlah,

                            'status_pembayaran' => 'pending',

                            'tanggal_transaksi' => now(),
                        ]);
                    }

                    // Token disimpan sementara di cache Laravel.
                    $this->simpanToken(
                        $orderId,
                        $snapToken,
                        $konfig
                    );
                }

                return view(
                    'pengajuan-pemesanan.midtrans',
                    [
                        'pesanan' => $pesanan,

                        'snapToken' => $snapToken,

                        'clientKey' => $konfig['client_key'],

                        'snapJsUrl' => $konfig['is_production']
                            ? 'https://app.midtrans.com/snap/snap.js'
                            : 'https://app.sandbox.midtrans.com/snap/snap.js',
                    ]
                );
            });

        } catch (
            \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e
        ) {

            throw $e;

        } catch (\Throwable $e) {

            report($e);

            return redirect()
                ->route('riwayat.index')
                ->with(
                    'error',
                    'Pembayaran belum dapat dibuka. Silakan coba kembali atau gunakan tagihan sebelumnya jika masih aktif.'
                );
        }
    }

    // Menyamakan status pembayaran dengan Midtrans.
    // Tetap digunakan pada localhost.
    public function sinkronPembayaran($id_pesanan)
    {
        $konfig = $this->konfigMidtrans();

        $hasil = DB::transaction(function () use (
            $id_pesanan,
            $konfig
        ) {

            $pesanan = Pesanan::where(
                'id_pesanan',
                $id_pesanan
            )
                ->where(
                    'id_customer',
                    Auth::guard('customer')->id()
                )
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa seluruh transaksi, tidak hanya
            // transaksi terbaru pada pesanan tersebut.
            $daftarTransaksi = Transaksi::where(
                'id_pesanan',
                $pesanan->id_pesanan
            )
                ->orderByDesc('id_transaksi')
                ->get();

            foreach ($daftarTransaksi as $transaksi) {

                $status = $this->ambilStatusMidtrans(
                    $transaksi->order_id_midtrans,
                    $konfig
                );

                if (
                    $status
                    && isset($status->transaction_status)
                ) {
                    $this->simpanStatusMidtrans(
                        $pesanan,
                        $transaksi,
                        $status
                    );
                }
            }

            return [
                'status' => $pesanan->fresh()
                    ->status_pesanan
            ];
        });

        return response()->json($hasil);
    }

    // Mengambil status asli transaksi dari Midtrans.
    private function ambilStatusMidtrans(
        string $orderId,
        array $konfig
    ): ?object {

        if (empty($konfig['server_key'])) {
            return null;
        }

        $baseUrl = $konfig['is_production']
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';

        try {

            $response = Http::withBasicAuth(
                $konfig['server_key'],
                ''
            )
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->get(
                    $baseUrl
                    . '/'
                    . rawurlencode($orderId)
                    . '/status'
                );

            $data = $response->object();

            if (! is_object($data)) {
                return null;
            }

            // Status 404 dibedakan dari gangguan koneksi.
            if (
                (string) ($data->status_code ?? '')
                    === '404'
                && (
                    $response->successful()
                    || $response->status() === 404
                )
            ) {
                return $data;
            }

            if (
                isset($data->transaction_status)
                && (string) ($data->order_id ?? '')
                    === $orderId
                && (
                    $response->successful()
                    || (string) ($data->status_code ?? '')
                        === '407'
                )
            ) {
                return $data;
            }

            return null;

        } catch (\Throwable $e) {

            report($e);

            return null;
        }
    }

    // Menyimpan status yang telah diperiksa dari Midtrans.
    private function simpanStatusMidtrans(
        Pesanan $pesanan,
        Transaksi $transaksi,
        object $status
    ): bool {

        $trx = strtolower(
            (string) (
                $status->transaction_status ?? ''
            )
        );

        if ($trx === '') {
            return false;
        }

        $transaksi = Transaksi::whereKey(
            $transaksi->id_transaksi
        )
            ->lockForUpdate()
            ->first();

        if (! $transaksi) {
            return false;
        }

        $fraudStatus = strtolower(
            (string) ($status->fraud_status ?? '')
        );

        $lunas = $trx === 'settlement'
            || (
                $trx === 'capture'
                && $fraudStatus === 'accept'
            );

        // Pembayaran kartu yang belum memperoleh
        // persetujuan fraud check tidak dianggap lunas.
        if (
            $trx === 'capture'
            && $fraudStatus !== 'accept'
        ) {
            $trx = 'pending';
        }

        // Memastikan nominal transaksi sesuai.
        if (
            isset($status->gross_amount)
            && (
                ! is_numeric($status->gross_amount)
                || abs(
                    (float) $status->gross_amount
                    - (float) $transaksi->jumlah_bayar
                ) > 0.01
            )
        ) {
            return false;
        }

        if (
            $lunas
            && ! isset($status->gross_amount)
        ) {
            return false;
        }

        // Mencegah transaksi settlement tertimpa
        // status lama yang belum berhasil.
        if (
            $transaksi->status_pembayaran
                === 'settlement'
            && in_array(
                $trx,
                [
                    'pending',
                    'expire',
                    'cancel',
                    'deny',
                    'failure',
                ],
                true
            )
        ) {
            return true;
        }

        $transaksi->fill([
            'status_pembayaran' => $trx,

            'metode_pembayaran' =>
                $status->payment_type
                    ?? $transaksi->metode_pembayaran,
        ]);

        if ($transaksi->isDirty()) {
            $transaksi->save();
        }

        // Hanya pembayaran berhasil dengan nominal sesuai
        // yang dapat mengubah status pesanan.
        if (
            $lunas
            && $pesanan->status_pesanan
                === 'Menunggu Pembayaran'
        ) {

            $totalPesanan = (float) $pesanan->total_harga
                + (float) $pesanan->ongkir;

            if (
                abs(
                    (float) $transaksi->jumlah_bayar
                    - $totalPesanan
                ) > 0.01
            ) {
                return false;
            }

            $pesanan->update([
                'status_pesanan' => 'Sudah Dibayar'
            ]);
        }

        // Pembayaran kedaluwarsa tidak membatalkan pesanan.

        return true;
    }

    // Pemeriksaan konservatif sesi Snap lama.
    // Tidak menentukan atau mengubah expiry Midtrans.
    private function melewatiMaksimumSesi(
        Transaksi $transaksi
    ): bool {

        $terakhir = $transaksi->tanggal_transaksi;

        if (
            $transaksi->updated_at
            && $transaksi->updated_at
                ->greaterThan($terakhir)
        ) {
            $terakhir = $transaksi->updated_at;
        }

        return $terakhir
            ->copy()
            ->addDays(7)
            ->lessThanOrEqualTo(now());
    }

    // Kunci cache untuk menyimpan token pembayaran sementara.
    private function kunciToken(
        string $orderId,
        array $konfig
    ): string {

        $mode = $konfig['is_production']
            ? 'production'
            : 'sandbox';

        return 'midtrans-token-'
            . $mode
            . '-'
            . $orderId;
    }

    private function simpanToken(
        string $orderId,
        string $token,
        array $konfig
    ): void {

        try {

            Cache::store('file')->put(
                $this->kunciToken($orderId, $konfig),
                $token,
                now()->addHours(24)
            );

        } catch (\Throwable $e) {

            report($e);
        }
    }

    private function ambilToken(
        string $orderId,
        array $konfig
    ): ?string {

        try {

            $token = Cache::store('file')->get(
                $this->kunciToken($orderId, $konfig)
            );

            return is_string($token)
                ? $token
                : null;

        } catch (\Throwable $e) {

            report($e);

            return null;
        }
    }

    private function konfigMidtrans(): array
    {
        // Sesuaikan dengan tempat partner menyimpan
        // kunci Midtrans.
        $sumber = config('midtrans')
            ?? config('services.midtrans')
            ?? [];

        return [
            'server_key' => $sumber['server_key']
                ?? env('MIDTRANS_SERVER_KEY'),

            'client_key' => $sumber['client_key']
                ?? env('MIDTRANS_CLIENT_KEY'),

            'is_production' => filter_var(
                $sumber['is_production']
                    ?? env('MIDTRANS_IS_PRODUCTION', false),
                FILTER_VALIDATE_BOOLEAN
            ),
        ];
    }

    private function aturMidtrans(array $konfig): void
    {
        Config::$serverKey = $konfig['server_key'];
        Config::$isProduction = $konfig['is_production'];
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}