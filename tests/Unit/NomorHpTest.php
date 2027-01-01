<?php

namespace Tests\Unit;

use App\Support\NomorHp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NomorHpTest extends TestCase
{
    /** @return array<string, array{0: string, 1: string}> */
    public static function kasus(): array
    {
        return [
            'sudah bentuk lokal' => ['081234567890', '081234567890'],
            'dengan tanda hubung' => ['0812-3456-7890', '081234567890'],
            'dengan spasi dan kurung' => ['(0812) 3456 7890', '081234567890'],
            'kode negara dengan plus' => ['+62 812-3456-7890', '081234567890'],
            'kode negara tanpa plus' => ['6281234567890', '081234567890'],
            'bukan nomor dibiarkan' => ['abc', 'abc'],
        ];
    }

    #[DataProvider('kasus')]
    public function test_normalisasi_nomor_hp(string $masukan, string $harapan): void
    {
        $this->assertSame($harapan, NomorHp::normalisasi($masukan));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function kasusInternasional(): array
    {
        return [
            'bentuk lokal' => ['081234567890', '6281234567890'],
            'dengan tanda hubung' => ['0812-3456-7890', '6281234567890'],
            'sudah internasional dengan plus' => ['+62 812-3456-7890', '6281234567890'],
            'sudah internasional tanpa plus' => ['6281234567890', '6281234567890'],
            'bukan nomor dibiarkan' => ['abc', 'abc'],
        ];
    }

    #[DataProvider('kasusInternasional')]
    public function test_bentuk_internasional_untuk_tautan_whatsapp(string $masukan, string $harapan): void
    {
        $this->assertSame($harapan, NomorHp::internasional($masukan));
    }
}