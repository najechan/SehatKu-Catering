<?php

namespace App\Support;

class Rupiah
{
    public static function format(int|float $angka): string
    {
        return 'Rp' . number_format($angka, 0, ',', '.');
    }
}