<?php

namespace App\Services;

use Illuminate\Support\Collection;

final readonly class RincianKeranjang
{
    /** @param Collection<int, BarisKeranjang> $baris */
    public function __construct(
        public Collection $baris,
        public int $totalHarga,
        public int $totalKalori,
        public int $totalPorsi,
        public int $menuDihapus = 0,
    ) {
    }

    public function kosong(): bool
    {
        return $this->baris->isEmpty();
    }
}