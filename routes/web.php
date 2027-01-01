<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\PesananController as AdminPesananController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\KalkulatorController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

Route::get('/', BerandaController::class)->name('beranda');

Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/{menu}', [MenuController::class, 'show'])->whereNumber('menu')->name('menu.show');

Route::get('/kalkulator', [KalkulatorController::class, 'index'])->name('kalkulator.index');
Route::post('/kalkulator', [KalkulatorController::class, 'hitung'])->name('kalkulator.hitung');

Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
Route::post('/keranjang', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
Route::patch('/keranjang/{menu}', [KeranjangController::class, 'ubah'])->whereNumber('menu')->name('keranjang.ubah');
Route::delete('/keranjang/{menu}', [KeranjangController::class, 'hapus'])->whereNumber('menu')->name('keranjang.hapus');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('checkout.store');

Route::get('/pesanan/berhasil', [PesananController::class, 'berhasil'])->name('pesanan.berhasil');

Route::get('/pesanan/cek', [PesananController::class, 'cek'])->name('pesanan.cek');
Route::post('/pesanan/cek', [PesananController::class, 'verifikasi'])
    ->middleware('throttle:cek-pesanan')
    ->name('pesanan.verifikasi');
Route::post('/pesanan/bukti', [PesananController::class, 'unggahBukti'])
    ->middleware('throttle:10,1')
    ->name('pesanan.bukti');

// Admin: halaman login hanya untuk tamu; semua rute lain wajib login (middleware auth).
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');

        Route::resource('kategori', AdminKategoriController::class)
            ->except(['create', 'show'])
            ->parameters(['kategori' => 'kategori']);

        Route::patch('menu/{menu}/status', [AdminMenuController::class, 'ubahStatus'])->name('menu.status');
        Route::resource('menu', AdminMenuController::class)
            ->except(['show'])
            ->parameters(['menu' => 'menu']);

        Route::get('pesanan', [AdminPesananController::class, 'index'])->name('pesanan.index');
        Route::get('pesanan/{pesanan}', [AdminPesananController::class, 'show'])->whereNumber('pesanan')->name('pesanan.show');
        Route::get('pesanan/{pesanan}/bukti', [AdminPesananController::class, 'bukti'])->whereNumber('pesanan')->name('pesanan.bukti');
        Route::patch('pesanan/{pesanan}/status', [AdminPesananController::class, 'ubahStatus'])->whereNumber('pesanan')->name('pesanan.status');
    });
});