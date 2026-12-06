<?php

namespace Tests\Unit;

use App\Services\HasilKalori;
use App\Services\KalkulatorKalori;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class KalkulatorKaloriTest extends TestCase
{
    /**
     * 10 kasus uji untuk NF-07. Nilai harapan dihitung terpisah dari kode ini,
     * dengan rumus Mifflin-St Jeor dan pembulatan setengah ke atas.
     *
     * Contoh hitung manual K1 (perempuan, 21 th, 55 kg, 160 cm, aktivitas ringan, jaga):
     *   BMR  = (10 x 55) + (6,25 x 160) - (5 x 21) - 161 = 550 + 1000 - 105 - 161 = 1284
     *   TDEE = 1284 x 1,375 = 1765,5, dibulatkan menjadi 1766
     *   target jaga = TDEE = 1766; per makan = 1765,5 / 3 = 588,5, dibulatkan ke 10 terdekat = 590
     *
     * K1, K5, K8, dan K10 sengaja jatuh tepat di ,5 untuk menguji pembulatan.
     * K6 menguji batas bawah BMR pada tujuan menurunkan berat badan.
     *
     * @return array<string, array<int, string|int|float>>
     */
    public static function kasusUji(): array
    {
        return [
            // jenis kelamin, usia, berat, tinggi, aktivitas, tujuan, BMR, TDEE, target harian, target per makan
            'K1 perempuan 21 th, ringan, jaga (prototipe)' => ['perempuan', 21, 55, 160, 'ringan', 'jaga', 1284, 1766, 1766, 590],
            'K2 laki-laki 30 th, sedang, jaga' => ['laki-laki', 30, 70, 175, 'sedang', 'jaga', 1649, 2556, 2556, 850],
            'K3 laki-laki 25 th, berat, turun' => ['laki-laki', 25, 80, 180, 'berat', 'turun', 1805, 3114, 2614, 870],
            'K4 perempuan 40 th, sangat berat, naik' => ['perempuan', 40, 65, 165, 'sangat-berat', 'naik', 1320, 2508, 2808, 940],
            'K5 laki-laki 18 th, minim, naik' => ['laki-laki', 18, 60, 170, 'minim', 'naik', 1578, 1893, 2193, 730],
            'K6 perempuan 55 th, minim, turun (batas BMR)' => ['perempuan', 55, 50, 155, 'minim', 'turun', 1033, 1239, 1033, 340],
            'K7 laki-laki 70 th, ringan, jaga' => ['laki-laki', 70, 85, 168, 'ringan', 'jaga', 1555, 2138, 2138, 710],
            'K8 perempuan 28 th, 48,5 kg, sedang, jaga' => ['perempuan', 28, 48.5, 158, 'sedang', 'jaga', 1172, 1816, 1816, 610],
            'K9 laki-laki 45 th, sedang, turun' => ['laki-laki', 45, 95, 185, 'sedang', 'turun', 1886, 2924, 2424, 810],
            'K10 perempuan 35 th, berat, turun' => ['perempuan', 35, 72, 170, 'berat', 'turun', 1447, 2495, 1995, 670],
        ];
    }

    #[DataProvider('kasusUji')]
    public function test_hasil_sama_dengan_perhitungan_manual(
        string $jenisKelamin,
        int $usia,
        float $berat,
        float $tinggi,
        string $aktivitas,
        string $tujuan,
        int $bmr,
        int $tdee,
        int $targetHarian,
        int $targetPerMakan,
    ): void {
        $hasil = (new KalkulatorKalori())->hitung($jenisKelamin, $usia, $berat, $tinggi, $aktivitas, $tujuan);

        $this->assertInstanceOf(HasilKalori::class, $hasil);
        $this->assertSame($bmr, $hasil->bmr, 'BMR');
        $this->assertSame($tdee, $hasil->tdee, 'TDEE');
        $this->assertSame($targetHarian, $hasil->targetHarian, 'Target harian');
        $this->assertSame($targetPerMakan, $hasil->targetPerMakan, 'Target per makan');
    }

    public function test_target_menurunkan_berat_tidak_di_bawah_bmr(): void
    {
        $hasil = (new KalkulatorKalori())->hitung('perempuan', 55, 50, 155, 'minim', 'turun');

        $this->assertSame($hasil->bmr, $hasil->targetHarian);
    }

    public function test_rentang_menu_untuk_target_prototipe(): void
    {
        [$min, $maks] = KalkulatorKalori::rentangMenu(590);

        $this->assertSame(354, $min);
        $this->assertSame(649, $maks);

        // Menu contoh dari prototipe: 360, 380, dan 450 kkal lolos; 340 dan di bawahnya tidak.
        foreach ([360, 380, 450] as $kalori) {
            $this->assertTrue($kalori >= $min && $kalori <= $maks, "$kalori kkal seharusnya lolos");
        }
        foreach ([340, 320, 290, 280, 260] as $kalori) {
            $this->assertFalse($kalori >= $min && $kalori <= $maks, "$kalori kkal seharusnya tidak lolos");
        }
    }

    public function test_aktivitas_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new KalkulatorKalori())->hitung('perempuan', 21, 55, 160, 'tidak-ada', 'jaga');
    }

    public function test_tujuan_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new KalkulatorKalori())->hitung('perempuan', 21, 55, 160, 'ringan', 'tidak-ada');
    }

    public function test_berat_nol_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new KalkulatorKalori())->hitung('perempuan', 21, 0, 160, 'ringan', 'jaga');
    }
}