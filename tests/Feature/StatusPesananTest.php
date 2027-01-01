<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StatusPesananTest extends TestCase
{
    /** @return array<string, array{0: string, 1: list<string>}> */
    public static function aturan(): array
    {
        return [
            'menunggu pembayaran' => [Pesanan::MENUNGGU_PEMBAYARAN, [Pesanan::DIPROSES, Pesanan::DIBATALKAN]],
            'diproses' => [Pesanan::DIPROSES, [Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::DIANTAR, Pesanan::DIBATALKAN]],
            'diantar' => [Pesanan::DIANTAR, [Pesanan::DIPROSES, Pesanan::SELESAI, Pesanan::DIBATALKAN]],
            'selesai' => [Pesanan::SELESAI, []],
            'dibatalkan' => [Pesanan::DIBATALKAN, []],
        ];
    }

    #[DataProvider('aturan')]
    public function test_status_berikutnya_sesuai_aturan(string $status, array $harapan): void
    {
        $pesanan = new Pesanan(['status' => $status]);

        $this->assertEqualsCanonicalizing($harapan, $pesanan->statusBerikutnya());
        $this->assertSame($harapan === [], $pesanan->statusAkhir());
    }

    public function test_status_yang_tidak_dikenal_tidak_punya_perpindahan(): void
    {
        $this->assertSame([], (new Pesanan(['status' => 'ngawur']))->statusBerikutnya());
    }

    public function test_setiap_status_punya_aturan_dan_label(): void
    {
        foreach (array_keys(Pesanan::DAFTAR_STATUS) as $status) {
            $this->assertArrayHasKey($status, Pesanan::TRANSISI, "Status {$status} belum punya aturan perpindahan.");
        }
    }

    public function test_perpindahan_hanya_menuju_status_yang_dikenal(): void
    {
        foreach (Pesanan::TRANSISI as $dari => $tujuan) {
            foreach ($tujuan as $status) {
                $this->assertArrayHasKey($status, Pesanan::DAFTAR_STATUS, "{$dari} menuju status tak dikenal: {$status}");
            }
        }
    }
}