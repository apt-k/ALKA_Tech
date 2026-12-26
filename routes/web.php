<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProdukController as AdminProdukController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\TransaksiController;
use App\Http\Controllers\Admin\LaporanKeuanganController;
use App\Http\Controllers\Admin\ProfilAdminController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\KatalogProdukController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\KustomisasiController;
use App\Http\Controllers\PengajuanPemesananController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\RiwayatPesananController;
use App\Http\Controllers\PenawaranController;
use App\Http\Controllers\TentangUsahaController;
use App\Http\Controllers\OngkirController;
use App\Http\Controllers\ProfilPenggunaController;

Route::redirect('/', '/katalog');
Route::get('/katalog', [KatalogProdukController::class, 'tampilKatalog'])->name('katalog.index');
Route::get('/katalog/cari', [KatalogProdukController::class, 'cariProduk'])->name('katalog.cari');
Route::get('/katalog/kategori/{id_kategori}', [KatalogProdukController::class, 'filterKategori'])
    ->whereNumber('id_kategori')->name('katalog.kategori');
Route::get('/produk/{id_produk}', [ProdukController::class, 'tampilkanDetail'])
    ->whereNumber('id_produk')->name('produk.detail');
// ---------- Halaman Tentang Usaha ----------

Route::get('/tentang-usaha', [
    TentangUsahaController::class,
    'tampilTentangUsaha'
])->name('tentang-usaha.index');

// ---------- Login pelanggan ----------
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::get('/auth/google', [CustomerAuthController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [CustomerAuthController::class, 'handleGoogleCallback'])->name('google.callback');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

// ---------- Pelanggan (wajib login) ----------
Route::middleware('auth:customer')->group(function () {
    // Keranjang
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::patch('/keranjang/{id}', [KeranjangController::class, 'update'])->whereNumber('id')->name('keranjang.update');
    Route::delete('/keranjang/{id}', [KeranjangController::class, 'destroy'])->whereNumber('id')->name('keranjang.destroy');

    // Kustomisasi Produk
    Route::get('/kustomisasi/{id}', [KustomisasiController::class, 'create'])
        ->whereNumber('id')->name('kustomisasi.create');
    Route::post('/kustomisasi/{id}', [KustomisasiController::class, 'store'])
        ->whereNumber('id')->name('kustomisasi.store');

    // Pengajuan Pemesanan
    Route::get('/pengajuan-pemesanan', [PengajuanPemesananController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan-pemesanan', [PengajuanPemesananController::class, 'store'])->name('pengajuan.store');

    // Mencari lokasi berdasarkan alamat pelanggan
    Route::post('/ongkir/cari', [
    OngkirController::class,
    'cari'
    ])
        ->middleware('throttle:10,1')
        ->name('ongkir.cari');

    // Menghitung ongkos kirim
    Route::post('/ongkir/hitung', [
        OngkirController::class,
        'hitung'
    ])
        ->middleware('throttle:10,1')
        ->name('ongkir.hitung');

    // Riwayat Pesanan
    Route::get('/riwayat-pesanan', [RiwayatPesananController::class, 'tampilRiwayat'])->name('riwayat.index');
    Route::get('/riwayat-pesanan/{id_pesanan}', [RiwayatPesananController::class, 'tampilDetailKustom'])
    ->whereNumber('id_pesanan')->name('riwayat.detail');
    Route::get('/riwayat-pesanan/{id_pesanan}/standar', [RiwayatPesananController::class, 'tampilDetailStandar'])
    ->whereNumber('id_pesanan')->name('riwayat.detail.standar');
   
    // Pembayaran Midtrans untuk pesanan yang sudah ada
    Route::post('/pembayaran/{id_pesanan}', [RiwayatPesananController::class, 'lanjutPembayaran'])
        ->whereNumber('id_pesanan')->name('pembayaran.lanjut');
    Route::post('/pembayaran/{id_pesanan}/sinkron', [RiwayatPesananController::class, 'sinkronPembayaran'])
        ->whereNumber('id_pesanan')->name('pembayaran.sinkron');

    // Tanggapan pelanggan atas penawaran admin
    Route::post('/riwayat-pesanan/{id_pesanan}/setujui', [PenawaranController::class, 'setujuiPenawaran'])
        ->whereNumber('id_pesanan')->name('penawaran.setujui');
    Route::post('/riwayat-pesanan/{id_pesanan}/tolak', [PenawaranController::class, 'tolakPenawaran'])
        ->whereNumber('id_pesanan')->name('penawaran.tolak');
    Route::post('/riwayat-pesanan/{id_pesanan}/tawar', [PenawaranController::class, 'tawarPenawaran'])
        ->whereNumber('id_pesanan')->name('penawaran.tawar');

    // Profil Pengguna
    Route::get('/profil', [ProfilPenggunaController::class, 'tampilProfil'])
        ->name('profil.index');

    Route::patch('/profil', [ProfilPenggunaController::class, 'ubahProfil'])
        ->name('profil.update');
});

// ---------- Notifikasi Midtrans ----------
Route::post('/midtrans/notification', [PengajuanPemesananController::class, 'notification'])
    ->name('midtrans.notification');

// ---------- Admin ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/lupa-password', [AuthController::class, 'showForgotForm'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'resetPassword'])->name('password.reset');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Pengelolaan kategori dalam modul pengelolaan katalog
        Route::get('/produk/kategori', [KategoriController::class, 'index'])
            ->name('kategori.index');

        Route::get('/produk/kategori/create', [KategoriController::class, 'create'])
            ->name('kategori.create');

        Route::post('/produk/kategori', [KategoriController::class, 'store'])
            ->name('kategori.store');

        Route::get('/produk/kategori/{kategori}/edit', [KategoriController::class, 'edit'])
            ->name('kategori.edit');

        Route::put('/produk/kategori/{kategori}', [KategoriController::class, 'update'])
            ->name('kategori.update');

        Route::delete('/produk/kategori/{kategori}', [KategoriController::class, 'destroy'])
            ->name('kategori.destroy');

        // Pengelolaan produk
        Route::resource('produk', AdminProdukController::class)->except('show');
        
        // Pengelolaan Data Pelanggan (ALK-011)
        Route::get('/pelanggan', [PelangganController::class, 'tampilPelanggan'])->name('pelanggan.index');
        Route::get('/pelanggan/ekspor', [PelangganController::class, 'eksporCsv'])->name('pelanggan.ekspor');
        Route::get('/pelanggan/{id_customer}', [PelangganController::class, 'tampilDetail'])
            ->whereNumber('id_customer')->name('pelanggan.show');
        Route::patch('/pelanggan/{id_customer}/status', [PelangganController::class, 'ubahStatus'])
            ->whereNumber('id_customer')->name('pelanggan.status');
        Route::delete('/pelanggan/{id_customer}', [PelangganController::class, 'hapusPelanggan'])
            ->whereNumber('id_customer')->name('pelanggan.destroy');

        // Pengelolaan Pesanan
        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{id_pesanan}', [PesananController::class, 'show'])->whereNumber('id_pesanan')
            ->name('pesanan.show');
        Route::post('/pesanan/{id_pesanan}/status', [PesananController::class, 'ubahStatus'])->whereNumber('id_pesanan')
            ->name('pesanan.status');
        Route::post('/pesanan/{id_pesanan}/penawaran', [PesananController::class, 'kirimPenawaran'])->whereNumber('id_pesanan')->name('pesanan.penawaran');
        Route::post('/pesanan/{id_pesanan}/tawaran/setujui', [PesananController::class, 'setujuiTawaran'])->whereNumber('id_pesanan')->name('pesanan.tawaran.setujui');
        Route::post('/pesanan/{id_pesanan}/tawaran/tolak', [PesananController::class, 'tolakTawaran'])->whereNumber('id_pesanan')->name('pesanan.tawaran.tolak');
        
        // Pengelolaan Transaksi
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/unduh', [TransaksiController::class, 'unduh'])->name('transaksi.unduh');
        Route::post('/transaksi/sinkron', [TransaksiController::class, 'sinkron'])->name('transaksi.sinkron');
        Route::get('/transaksi/{id_transaksi}', [TransaksiController::class, 'detail'])
            ->whereNumber('id_transaksi')->name('transaksi.detail');

        // Laporan Keuangan (ALK-014)
        Route::get('/laporan-keuangan', [LaporanKeuanganController::class, 'tampilLaporan'])->name('laporan.index');
        Route::get('/laporan-keuangan/cetak', [LaporanKeuanganController::class, 'cetakLaporan'])->name('laporan.cetak');
        
        // Profil Admin dan Informasi Usaha
        Route::get('/profil', [ProfilAdminController::class, 'index'])
            ->name('profil.index');
        Route::patch('/profil/akun', [ProfilAdminController::class, 'updateAkun'])
            ->name('profil.akun.update');
        Route::patch('/profil/password', [ProfilAdminController::class, 'updatePassword'])
            ->name('profil.password.update');
        Route::patch('/profil/usaha', [ProfilAdminController::class, 'updateUsaha'])
            ->name('profil.usaha.update');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
