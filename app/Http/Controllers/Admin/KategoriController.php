<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriRequest;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        $daftarKategori = Kategori::withCount('menu')->orderBy('nama')->get();

        return view('admin.kategori.index', compact('daftarKategori'));
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        $nama = $request->validated('nama');

        Kategori::create(['nama' => $nama, 'slug' => Kategori::buatSlug($nama)]);

        return redirect()->route('admin.kategori.index')
            ->with('sukses', "Kategori \"{$nama}\" ditambahkan.");
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.kategori.edit', compact('kategori'));
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $nama = $request->validated('nama');

        $kategori->update(['nama' => $nama, 'slug' => Kategori::buatSlug($nama)]);

        return redirect()->route('admin.kategori.index')
            ->with('sukses', "Kategori \"{$nama}\" diperbarui.");
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        // Menu nonaktif juga dihitung; foreign key di database menjadi pengaman terakhir.
        $jumlahMenu = $kategori->menu()->count();

        if ($jumlahMenu > 0) {
            return redirect()->route('admin.kategori.index')->with(
                'galat',
                "Kategori \"{$kategori->nama}\" masih dipakai {$jumlahMenu} menu. Pindahkan atau hapus menu itu terlebih dahulu."
            );
        }

        $nama = $kategori->nama;
        $kategori->delete();

        return redirect()->route('admin.kategori.index')
            ->with('sukses', "Kategori \"{$nama}\" dihapus.");
    }
}