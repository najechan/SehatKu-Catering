<?php

namespace App\Services;

use App\Models\Menu;

final readonly class BarisKeranjang
{
    public function __construct(
        public Menu $menu,
        public int $jumlah,
        public int $subtotalHarga,
        public int $subtotalKalori,
    ) {
    }
}