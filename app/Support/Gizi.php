<?php

namespace App\Support;

class Gizi
{
    /** Kalori dari makro: protein 4, karbohidrat 4, dan lemak 9 kkal per gram. */
    public static function kaloriDariMakro(float $protein, float $karbohidrat, float $lemak): int
    {
        return (int) round($protein * 4 + $karbohidrat * 4 + $lemak * 9);
    }

    /**
     * Jika kalori yang diisi menyimpang dari hitungan makro lebih dari batas toleransi,
     * kembalikan kalori hitungan makro. Selain itu null.
     */
    public static function kaloriMenyimpang(int $kalori, float $protein, float $karbohidrat, float $lemak): ?int
    {
        $dariMakro = self::kaloriDariMakro($protein, $karbohidrat, $lemak);

        if ($dariMakro <= 0) {
            return null;
        }

        $toleransi = (float) config('sehatku.toleransi_kalori_persen');

        // Dihitung dengan perkalian agar tidak terpengaruh galat desimal di batas tepat.
        return abs($kalori - $dariMakro) * 100 > $toleransi * $dariMakro ? $dariMakro : null;
    }
}