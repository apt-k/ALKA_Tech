<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\KustomisasiController;
use App\Http\Controllers\PengajuanPemesananController;

Route::redirect('/', '/katalog');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{id}', [KatalogController::class, 'show'])->whereNumber('id')->name('katalog.show');

// Login pelanggan
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::get('/auth/google', [CustomerAuthController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [CustomerAuthController::class, 'handleGoogleCallback'])->name('google.callback');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

Route::middleware('auth:customer')->group(function () {
    // Keranjang
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::patch('/keranjang/{id}', [KeranjangController::class, 'update'])->whereNumber('id')->name('keranjang.update');
    Route::delete('/keranjang/{id}', [KeranjangController::class, 'destroy'])->whereNumber('id')->name('keranjang.destroy');

    // ---------- Kustomisasi Produk ----------
Route::get(
    '/kustomisasi/{id}',
    [KustomisasiController::class, 'create']
)->whereNumber('id')->name('kustomisasi.create');

Route::post(
    '/kustomisasi/{id}',
    [KustomisasiController::class, 'store']
)->whereNumber('id')->name('kustomisasi.store');

// ---------- Pengajuan Pemesanan ----------
Route::get(
    '/pengajuan-pemesanan',
    [PengajuanPemesananController::class, 'index']
)->name('pengajuan.index');

Route::post(
    '/pengajuan-pemesanan',
    [PengajuanPemesananController::class, 'store']
)->name('pengajuan.store');

    Route::get('/riwayat-pesanan', function () {
        return 'Halaman riwayat pesanan (belum dibuat)';
    })->name('riwayat.index');
});

// ---------- Notifikasi Midtrans ----------
Route::post(
    '/midtrans/notification',
    [PengajuanPemesananController::class, 'notification']
)->name('midtrans.notification');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('produk', ProdukController::class)->except('show');
        Route::resource('kategori', KategoriController::class)->except('show');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
