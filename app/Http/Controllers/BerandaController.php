<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        $menuUnggulan = Menu::aktif()
            ->unggulan()
            ->with('kategori')
            ->orderBy('nama')
            ->limit(3)
            ->get();

        return view('beranda', compact('menuUnggulan'));
    }
}