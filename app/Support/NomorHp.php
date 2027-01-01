<?php

namespace App\Support;

class NomorHp
{
    /** Bentuk lokal tanpa pemisah: "+62 812-3456-7890" menjadi "081234567890". */
    public static function normalisasi(string $nomor): string
    {
        $bersih = preg_replace('/[\s\-().]/', '', $nomor) ?? '';

        if (str_starts_with($bersih, '+62')) {
            return '0' . substr($bersih, 3);
        }

        if (str_starts_with($bersih, '62')) {
            return '0' . substr($bersih, 2);
        }

        return $bersih;
    }

     /** Bentuk internasional tanpa plus untuk tautan wa.me: "081234567890" menjadi "6281234567890". */
    public static function internasional(string $nomor): string
    {
        $lokal = self::normalisasi($nomor);

        return str_starts_with($lokal, '0') ? '62' . substr($lokal, 1) : $lokal;
    }
}