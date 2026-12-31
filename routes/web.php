<?php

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