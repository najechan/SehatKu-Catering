<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MenuRequest;
use App\Models\Kategori;
use App\Models\Menu;
use App\Services\PengelolaMenu;
use App\Support\Gizi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $kata = $this->teks($request->query('q'), 100);
        $slug = $this->teks($request->query('kategori'), 120);

        $daftarMenu = Menu::with('kategori')
            ->withCount('detailPesanan')
            ->cari($kata)
            ->diKategori($slug)
            ->orderBy('nama')
            ->paginate((int) config('sehatku.menu_admin_per_halaman'))
            ->withQueryString();

        $daftarKategori = Kategori::orderBy('nama')->get();

        return view('admin.menu.index', compact('daftarMenu', 'daftarKategori', 'kata', 'slug'));
    }

    public function create(): View
    {
        return view('admin.menu.create', [
            'menu' => new Menu(),
            'daftarKategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function store(MenuRequest $request, PengelolaMenu $pengelola): RedirectResponse
    {
        $menu = $pengelola->simpan(
            null,
            $request->atribut(),
            $request->file('foto_utama'),
            $request->galeriBaru(),
            [],
            false,
        );

        return $this->selesai($menu, 'ditambahkan');
    }

    public function edit(Menu $menu): View
    {
        $menu->load('foto');

        return view('admin.menu.edit', [
            'menu' => $menu,
            'daftarKategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function update(MenuRequest $request, Menu $menu, PengelolaMenu $pengelola): RedirectResponse
    {
        $menu = $pengelola->simpan(
            $menu,
            $request->atribut(),
            $request->file('foto_utama'),
            $request->galeriBaru(),
            $request->hapusFotoIds(),
            $request->hapusFotoUtama(),
        );

        return $this->selesai($menu, 'diperbarui');
    }

    public function ubahStatus(Menu $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        $pesan = $menu->is_active
            ? "Menu \"{$menu->nama}\" diaktifkan dan tampil di katalog."
            : "Menu \"{$menu->nama}\" dinonaktifkan dan disembunyikan dari katalog.";

        return redirect()->back(302, [], route('admin.menu.index'))->with('sukses', $pesan);
    }

    public function destroy(Menu $menu, PengelolaMenu $pengelola): RedirectResponse
    {
        // Menu yang pernah dipesan dijaga juga oleh foreign key di database.
        if ($menu->detailPesanan()->exists()) {
            return redirect()->route('admin.menu.index')->with(
                'galat',
                "Menu \"{$menu->nama}\" sudah pernah dipesan sehingga tidak bisa dihapus. Nonaktifkan saja agar tidak tampil di katalog."
            );
        }

        $nama = $menu->nama;
        $pengelola->hapus($menu);

        return redirect()->route('admin.menu.index')->with('sukses', "Menu \"{$nama}\" dihapus.");
    }

    private function selesai(Menu $menu, string $aksi): RedirectResponse
    {
        $respons = redirect()->route('admin.menu.index')
            ->with('sukses', "Menu \"{$menu->nama}\" {$aksi}.");

        $dariMakro = Gizi::kaloriMenyimpang(
            (int) $menu->kalori,
            (float) $menu->protein,
            (float) $menu->karbohidrat,
            (float) $menu->lemak,
        );

        if ($dariMakro !== null) {
            $batas = config('sehatku.toleransi_kalori_persen');

            $respons->with(
                'peringatan',
                "Kalori {$menu->kalori} kkal berbeda lebih dari {$batas}% dari hitungan makro ({$dariMakro} kkal). "
                . 'Periksa kembali data gizi menu ini.'
            );
        }

        return $respons;
    }

    /** Ambil input query sebagai teks aman; parameter array atau kosong menjadi ''. */
    private function teks(mixed $nilai, int $maks): string
    {
        return is_string($nilai) ? trim(mb_substr($nilai, 0, $maks)) : '';
    }
}