<?php

namespace App\Support;

class Angka
{
    /** Bilangan dengan pemisah ribuan titik: 1284 menjadi "1.284". */
    public static function bulat(int|float $angka): string
    {
        return number_format($angka, 0, ',', '.');
    }

    /** Satu desimal dengan koma, ",0" dibuang: 32.0 menjadi "32", 9.5 menjadi "9,5". */
    public static function ringkas(int|float|string $angka): string
    {
        $teks = number_format((float) $angka, 1, ',', '.');

        return str_ends_with($teks, ',0') ? substr($teks, 0, -2) : $teks;
    }
}