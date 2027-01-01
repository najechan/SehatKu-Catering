<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\RekapDapur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RekapDapurTest extends TestCase
{
    use RefreshDatabase;

    private Menu $ayam;

    private Menu $nasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa']);
        $this->nasi = Menu::factory()->create(['nama' => 'Nasi Merah']);
    }

    /** @param list<array{0: Menu, 1: int}> $isi */
    private function pesanan(string $status, string $tanggalAntar, array $isi): Pesanan
    {
        $pesanan = Pesanan::factory()->status($status)->create(['tanggal_antar' => $tanggalAntar]);

        foreach ($isi as [$menu, $jumlah]) {
            DetailPesanan::factory()->for($pesanan, 'pesanan')->for($menu, 'menu')
                ->create(['jumlah' => $jumlah, 'subtotal' => $jumlah * 32000]);
        }

        return $pesanan;
    }

    private function rekap(string $tanggal)
    {
        return app(RekapDapur::class)->untukTanggal(Carbon::parse($tanggal));
    }

    public function test_porsi_dijumlahkan_per_menu_dan_hanya_status_untuk_rekap(): void
    {
        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$this->ayam, 2], [$this->nasi, 1]]);
        $this->pesanan(Pesanan::SELESAI, '2027-01-01', [[$this->ayam, 1]]);
        $this->pesanan(Pesanan::DIANTAR, '2027-01-01', [[$this->nasi, 3]]);

        // Tidak dihitung: menunggu pembayaran dan dibatalkan.
        $this->pesanan(Pesanan::MENUNGGU_PEMBAYARAN, '2027-01-01', [[$this->ayam, 5]]);
        $this->pesanan(Pesanan::DIBATALKAN, '2027-01-01', [[$this->nasi, 4]]);

        $hasil = $this->rekap('2027-01-01');

        $ayam = $hasil->baris->firstWhere('nama', 'Ayam Quinoa');
        $nasi = $hasil->baris->firstWhere('nama', 'Nasi Merah');

        $this->assertSame(3, $ayam->porsi);
        $this->assertSame(2, $ayam->jumlah_pesanan);
        $this->assertSame(4, $nasi->porsi);
        $this->assertSame(2, $nasi->jumlah_pesanan);
        $this->assertSame(7, $hasil->totalPorsi);
        $this->assertFalse($hasil->kosong());
    }

    public function test_hanya_pesanan_pada_tanggal_yang_dipilih(): void
    {
        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$this->ayam, 2]]);
        $this->pesanan(Pesanan::DIPROSES, '2026-12-31', [[$this->ayam, 10]]);
        $this->pesanan(Pesanan::DIPROSES, '2027-01-02', [[$this->ayam, 20]]);

        $this->assertSame(2, $this->rekap('2027-01-01')->totalPorsi);
        $this->assertSame(10, $this->rekap('2026-12-31')->totalPorsi);
        $this->assertSame(20, $this->rekap('2027-01-02')->totalPorsi);
    }

    public function test_urutan_porsi_terbanyak_lalu_nama(): void
    {
        $smoothie = Menu::factory()->create(['nama' => 'Smoothie Bowl']);

        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$this->nasi, 2], [$this->ayam, 2], [$smoothie, 5]]);

        $this->assertSame(
            ['Smoothie Bowl', 'Ayam Quinoa', 'Nasi Merah'],
            $this->rekap('2027-01-01')->baris->pluck('nama')->all()
        );
    }

    public function test_total_pesanan_menghitung_pesanan_unik_bukan_jumlah_baris(): void
    {
        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$this->ayam, 1], [$this->nasi, 1]]);
        $this->pesanan(Pesanan::SELESAI, '2027-01-01', [[$this->ayam, 1]]);

        $hasil = $this->rekap('2027-01-01');

        $this->assertCount(2, $hasil->baris);
        $this->assertSame(2, $hasil->totalPesanan);
    }

    public function test_pesanan_menunggu_pembayaran_dihitung_terpisah(): void
    {
        $this->pesanan(Pesanan::MENUNGGU_PEMBAYARAN, '2027-01-01', [[$this->ayam, 5]]);
        $this->pesanan(Pesanan::MENUNGGU_PEMBAYARAN, '2027-01-01', [[$this->nasi, 1]]);
        $this->pesanan(Pesanan::MENUNGGU_PEMBAYARAN, '2027-01-02', [[$this->nasi, 1]]);

        $hasil = $this->rekap('2027-01-01');

        $this->assertSame(2, $hasil->menungguPembayaran);
        $this->assertSame(0, $hasil->totalPorsi);
        $this->assertTrue($hasil->kosong());
    }

    public function test_tanggal_tanpa_pesanan_menghasilkan_rekap_kosong(): void
    {
        $hasil = $this->rekap('2027-03-01');

        $this->assertTrue($hasil->kosong());
        $this->assertSame(0, $hasil->totalPorsi);
        $this->assertSame(0, $hasil->totalPesanan);
        $this->assertSame(0, $hasil->menungguPembayaran);
    }
}