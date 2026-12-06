<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Estimasi kebutuhan kalori: BMR (Mifflin-St Jeor), lalu TDEE, lalu target sesuai tujuan.
 * Hasilnya perkiraan untuk populasi umum dan bukan saran medis.
 */
final class KalkulatorKalori
{
    public const LAKI_LAKI = 'laki-laki';
    public const PEREMPUAN = 'perempuan';

    public const JENIS_KELAMIN = [
        self::LAKI_LAKI => 'Laki-laki',
        self::PEREMPUAN => 'Perempuan',
    ];

    /** Faktor pengali BMR menjadi TDEE (Bab 2.7 proposal). */
    public const AKTIVITAS = [
        'minim' => ['label' => 'Hampir tidak berolahraga', 'faktor' => 1.2],
        'ringan' => ['label' => 'Aktivitas ringan', 'faktor' => 1.375],
        'sedang' => ['label' => 'Aktivitas sedang', 'faktor' => 1.55],
        'berat' => ['label' => 'Aktivitas berat', 'faktor' => 1.725],
        'sangat-berat' => ['label' => 'Aktivitas sangat berat', 'faktor' => 1.9],
    ];

    /** Penyesuaian kalori harian terhadap TDEE (kkal). */
    public const TUJUAN = [
        'turun' => ['label' => 'Menurunkan berat badan', 'selisih' => -500],
        'jaga' => ['label' => 'Menjaga berat badan', 'selisih' => 0],
        'naik' => ['label' => 'Menambah berat badan', 'selisih' => 300],
    ];

    /** Anggapan jumlah makan per hari untuk membagi target harian. */
    public const MAKAN_PER_HARI = 3;

    /** Target per makan dibulatkan ke kelipatan ini (kkal). */
    public const PEMBULATAN_PER_MAKAN = 10;

    /** Menu direkomendasikan jika kalorinya 60% sampai 110% dari target per makan. */
    public const RENTANG_MIN_PERSEN = 60;
    public const RENTANG_MAKS_PERSEN = 110;

    public function hitung(
        string $jenisKelamin,
        int $usia,
        float $berat,
        float $tinggi,
        string $aktivitas,
        string $tujuan,
    ): HasilKalori {
        if (! isset(self::JENIS_KELAMIN[$jenisKelamin])) {
            throw new InvalidArgumentException("Jenis kelamin tidak dikenal: {$jenisKelamin}");
        }

        if (! isset(self::AKTIVITAS[$aktivitas])) {
            throw new InvalidArgumentException("Tingkat aktivitas tidak dikenal: {$aktivitas}");
        }

        if (! isset(self::TUJUAN[$tujuan])) {
            throw new InvalidArgumentException("Tujuan tidak dikenal: {$tujuan}");
        }

        if ($usia <= 0 || $berat <= 0 || $tinggi <= 0) {
            throw new InvalidArgumentException('Usia, berat, dan tinggi harus lebih dari 0.');
        }

        $bmr = $this->hitungBmr($jenisKelamin, $usia, $berat, $tinggi);
        $tdee = $bmr * self::AKTIVITAS[$aktivitas]['faktor'];
        $target = $this->sesuaikanDenganTujuan($bmr, $tdee, $tujuan);

        $perMakan = (int) round($target / self::MAKAN_PER_HARI / self::PEMBULATAN_PER_MAKAN)
            * self::PEMBULATAN_PER_MAKAN;

        return new HasilKalori(
            bmr: (int) round($bmr),
            tdee: (int) round($tdee),
            targetHarian: (int) round($target),
            targetPerMakan: $perMakan,
        );
    }

    /**
     * Batas kalori menu yang cocok untuk satu kali makan: [minimum, maksimum].
     * Memakai hitungan bilangan bulat agar hasilnya pasti (tanpa galat desimal).
     *
     * @return array{0: int, 1: int}
     */
    public static function rentangMenu(int $targetPerMakan): array
    {
        return [
            intdiv($targetPerMakan * self::RENTANG_MIN_PERSEN, 100),
            intdiv($targetPerMakan * self::RENTANG_MAKS_PERSEN + 99, 100),
        ];
    }

    private function hitungBmr(string $jenisKelamin, int $usia, float $berat, float $tinggi): float
    {
        $dasar = (10 * $berat) + (6.25 * $tinggi) - (5 * $usia);

        return $jenisKelamin === self::LAKI_LAKI ? $dasar + 5 : $dasar - 161;
    }

    private function sesuaikanDenganTujuan(float $bmr, float $tdee, string $tujuan): float
    {
        $target = $tdee + self::TUJUAN[$tujuan]['selisih'];

        // Target menurunkan berat badan tidak boleh di bawah BMR.
        return $tujuan === 'turun' ? max($target, $bmr) : $target;
    }
}