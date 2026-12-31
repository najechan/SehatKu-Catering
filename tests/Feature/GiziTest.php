<?php

namespace Tests\Feature;

use App\Support\Gizi;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GiziTest extends TestCase
{
    public function test_kalori_dari_makro_mengikuti_rumus_4_4_9(): void
    {
        $this->assertSame(361, Gizi::kaloriDariMakro(32, 38, 9));
        $this->assertSame(0, Gizi::kaloriDariMakro(0, 0, 0));
    }

    /** @return array<string, array{0: int, 1: float, 2: float, 3: float, 4: ?int}> */
    public static function kasus(): array
    {
        return [
            'sesuai (5%)' => [380, 32, 38, 9, null],
            'tepat di batas atas 15%' => [115, 25, 0, 0, null],
            'tepat di batas bawah 15%' => [85, 25, 0, 0, null],
            'sedikit di atas batas' => [116, 25, 0, 0, 100],
            'sedikit di bawah batas' => [84, 25, 0, 0, 100],
            'jauh menyimpang' => [600, 32, 38, 9, 361],
            'makro belum diisi' => [380, 0, 0, 0, null],
        ];
    }

    #[DataProvider('kasus')]
    public function test_deteksi_kalori_yang_menyimpang(int $kalori, float $p, float $k, float $l, ?int $harapan): void
    {
        $this->assertSame($harapan, Gizi::kaloriMenyimpang($kalori, $p, $k, $l));
    }

    public function test_semua_menu_contoh_seeder_lolos_toleransi(): void
    {
        $data = [
            [380, 32, 38, 9], [320, 28, 14, 18], [290, 9, 48, 7], [450, 35, 55, 9],
            [260, 7, 45, 6], [340, 22, 30, 15], [280, 26, 20, 10], [360, 28, 32, 13],
        ];

        foreach ($data as [$kalori, $p, $k, $l]) {
            $this->assertNull(Gizi::kaloriMenyimpang($kalori, $p, $k, $l), "Menu {$kalori} kkal menyimpang");
        }
    }
}