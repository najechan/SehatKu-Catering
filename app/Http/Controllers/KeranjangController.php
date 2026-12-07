<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\Keranjang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Keranjang $keranjang): View
    {
        $rincian = $keranjang->rincian();

        if ($rincian->menuDihapus > 0) {
            session()->now('galat', 'Sebagian menu sudah tidak tersedia dan dihapus dari keranjang.');
        }

        return view('keranjang.index', compact('rincian'));
    }

    public function tambah(Request $request, Keranjang $keranjang): RedirectResponse
    {
        $maks = Keranjang::maksPorsi();

        $data = $request->validateWithBag('keranjang', [
            'menu_id' => ['required', 'integer', Rule::exists('menu', 'id')->where('is_active', true)],
            'jumlah' => ['required', 'integer', "between:1,{$maks}"],
        ]);

        $menuId = (int) $data['menu_id'];
        $diminta = ($keranjang->isi()[$menuId] ?? 0) + (int) $data['jumlah'];
        $akhir = $keranjang->tambah($menuId, (int) $data['jumlah']);
        $nama = Menu::findOrFail($menuId)->nama;

        $pesan = $akhir < $diminta
            ? "{$nama}: jumlah dibatasi maksimal {$maks} porsi per menu."
            : "{$nama} ditambahkan ke keranjang (jumlah: {$akhir}).";

        return back()->with('sukses', $pesan);
    }

    public function ubah(Request $request, Keranjang $keranjang, int $menu): RedirectResponse
    {
        $maks = Keranjang::maksPorsi();

        $data = $request->validateWithBag('keranjang', [
            'jumlah' => ['required', 'integer', "between:1,{$maks}"],
        ]);

        if (! $keranjang->ubah($menu, (int) $data['jumlah'])) {
            return redirect()->route('keranjang.index')
                ->with('galat', 'Menu itu tidak ada di keranjang Anda.');
        }

        return redirect()->route('keranjang.index')->with('sukses', 'Jumlah diperbarui.');
    }

    public function hapus(Keranjang $keranjang, int $menu): RedirectResponse
    {
        $keranjang->hapus($menu);

        return redirect()->route('keranjang.index')->with('sukses', 'Menu dihapus dari keranjang.');
    }
}