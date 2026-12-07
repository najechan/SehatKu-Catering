<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function berhasil(Request $request): View|RedirectResponse
    {
        $kode = $request->session()->get('pesanan_terakhir');

        $pesanan = is_string($kode)
            ? Pesanan::where('kode_pesanan', $kode)->with('detail.menu')->first()
            : null;

        if ($pesanan === null) {
            return redirect()->route('beranda');
        }

        $linkWhatsApp = 'https://wa.me/' . config('sehatku.whatsapp')
            . '?text=' . rawurlencode($pesanan->ringkasanWhatsApp());

        return view('pesanan.berhasil', compact('pesanan', 'linkWhatsApp'));
    }
}