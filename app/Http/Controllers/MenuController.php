<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $kata = $this->teks($request->query('q'), 100);
        $slug = $this->teks($request->query('kategori'), 120);

        $daftarMenu = Menu::aktif()
            ->with('kategori')
            ->cari($kata)
            ->diKategori($slug)
            ->orderBy('nama')
            ->paginate(config('sehatku.menu_per_halaman'))
            ->withQueryString();

        // Chip filter hanya menampilkan kategori yang punya menu aktif.
        $daftarKategori = Kategori::whereHas('menu', fn ($q) => $q->aktif())
            ->orderBy('nama')
            ->get();

        return view('menu.index', compact('daftarMenu', 'daftarKategori', 'kata', 'slug'));
    }

        public function show(Menu $menu): View
    {
        // Menu nonaktif tidak boleh dibuka lewat tautan langsung.
        abort_unless($menu->is_active, 404);

        $menu->load(['kategori', 'foto']);

        return view('menu.show', compact('menu'));
    }

    /** Ambil input query sebagai teks aman; parameter array atau kosong menjadi ''. */
    private function teks(mixed $nilai, int $maks): string
    {
        return is_string($nilai) ? trim(mb_substr($nilai, 0, $maks)) : '';
    }
}