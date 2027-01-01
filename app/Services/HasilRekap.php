<?php

namespace App\Services;

use Illuminate\Support\Collection;

final readonly class HasilRekap
{
    /** @param Collection<int, object{nama: string, porsi: int, jumlah_pesanan: int}> $baris */
    public function __construct(
        public Collection $baris,
        public int $totalPorsi,
        public int $totalPesanan,
        public int $menungguPembayaran,
    ) {
    }

    public function kosong(): bool
    {
        return $this->baris->isEmpty();
    }
}