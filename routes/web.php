<?php

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\KalkulatorController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

Route::get('/', BerandaController::class)->name('beranda');

Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/{menu}', [MenuController::class, 'show'])->whereNumber('menu')->name('menu.show');

Route::get('/kalkulator', [KalkulatorController::class, 'index'])->name('kalkulator.index');
Route::post('/kalkulator', [KalkulatorController::class, 'hitung'])->name('kalkulator.hitung');