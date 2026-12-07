<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\Keranjang;
use App\Services\PembuatPesanan;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, Keranjang $keranjang, PembuatPesanan $pembuat): RedirectResponse
    {
        $rincian = $keranjang->rincian();

        if ($rincian->kosong()) {
            return redirect()->route('keranjang.index')
                ->with('galat', 'Keranjang Anda masih kosong.');
        }

        // Jika ada menu yang baru saja tidak tersedia, pelanggan harus melihat total terbaru dulu.
        if ($rincian->menuDihapus > 0) {
            return redirect()->route('keranjang.index')
                ->with('galat', 'Sebagian menu sudah tidak tersedia. Periksa keranjang Anda sebelum memesan.');
        }

        $pesanan = $pembuat->buat($request->validated(), $rincian);

        $keranjang->kosongkan();
        session(['pesanan_terakhir' => $pesanan->kode_pesanan]);

        return redirect()->route('pesanan.berhasil')
            ->with('sukses', 'Pesanan berhasil dibuat. Simpan kode pesanan Anda.');
    }
}