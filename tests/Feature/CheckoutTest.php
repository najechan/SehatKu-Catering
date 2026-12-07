<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\Keranjang;
use App\Services\PembuatPesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Menu $ayam;
    private Menu $nasi;

    protected function setUp(): void
    {
        parent::setUp();

        // Waktu dibekukan agar aturan "paling cepat besok" bisa diuji secara pasti.
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $this->ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa', 'harga' => 32000, 'kalori' => 380]);
        $this->nasi = Menu::factory()->create(['nama' => 'Nasi Merah', 'harga' => 30000, 'kalori' => 450]);
    }

    private function isiKeranjang(): array
    {
        return ['keranjang' => [$this->ayam->id => 2, $this->nasi->id => 1]];
    }

    private function dataPemesan(array $ubah = []): array
    {
        return array_merge([
            'nama_pemesan' => 'Putri Najwa',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 12, Pekanbaru',
            'tanggal_antar' => '2026-12-11',
        ], $ubah);
    }

    public function test_checkout_membuat_pesanan_dengan_detail_dan_total(): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan())
            ->assertRedirect(route('pesanan.berhasil'))
            ->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();

        $this->assertSame('CTR-' . str_pad((string) $pesanan->id, 4, '0', STR_PAD_LEFT), $pesanan->kode_pesanan);
        $this->assertSame('Putri Najwa', $pesanan->nama_pemesan);
        $this->assertSame('081234567890', $pesanan->no_hp);
        $this->assertSame('2026-12-11', $pesanan->tanggal_antar->toDateString());
        $this->assertSame(94000, $pesanan->total_harga);
        $this->assertSame(1210, $pesanan->total_kalori);
        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->status);
        $this->assertNull($pesanan->bukti_bayar);

        $this->assertSame(2, DetailPesanan::count());

        $detail = DetailPesanan::where('menu_id', $this->ayam->id)->firstOrFail();
        $this->assertEquals(2, $detail->jumlah);
        $this->assertEquals(32000, $detail->harga_satuan);
        $this->assertEquals(380, $detail->kalori_satuan);
        $this->assertEquals(64000, $detail->subtotal);
    }

    public function test_keranjang_dikosongkan_dan_kode_disimpan_di_sesi(): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan());

        $pesanan = Pesanan::firstOrFail();

        $this->assertNull(session('keranjang'));
        $this->assertSame($pesanan->kode_pesanan, session('pesanan_terakhir'));
    }

    public function test_perubahan_harga_menu_tidak_mengubah_pesanan_lama(): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan());

        $this->ayam->update(['harga' => 99000, 'kalori' => 999]);

        $detail = DetailPesanan::where('menu_id', $this->ayam->id)->firstOrFail();
        $this->assertEquals(32000, $detail->harga_satuan);
        $this->assertEquals(380, $detail->kalori_satuan);
        $this->assertSame(94000, Pesanan::firstOrFail()->total_harga);
    }

    public function test_keranjang_kosong_tidak_membuat_pesanan(): void
    {
        $this->post(route('checkout.store'), $this->dataPemesan())
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('galat');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_menu_nonaktif_di_keranjang_menahan_checkout(): void
    {
        $this->nasi->update(['is_active' => false]);

        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan())
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('galat')
            ->assertSessionHas('keranjang', [$this->ayam->id => 2]);

        $this->assertSame(0, Pesanan::count());
    }

    /** @return array<string, array{0: array<string, string>, 1: string}> */
    public static function dataTidakValid(): array
    {
        return [
            'nama kosong' => [['nama_pemesan' => ''], 'nama_pemesan'],
            'nama terlalu pendek' => [['nama_pemesan' => 'Al'], 'nama_pemesan'],
            'nomor HP terlalu pendek' => [['no_hp' => '0812345'], 'no_hp'],
            'nomor HP berisi huruf' => [['no_hp' => '0812abc7890'], 'no_hp'],
            'nomor HP bukan seluler' => [['no_hp' => '0761123456'], 'no_hp'],
            'alamat terlalu pendek' => [['alamat' => 'Jl. A'], 'alamat'],
            'tanggal hari ini' => [['tanggal_antar' => '2026-12-10'], 'tanggal_antar'],
            'tanggal kemarin' => [['tanggal_antar' => '2026-12-09'], 'tanggal_antar'],
            'tanggal terlalu jauh' => [['tanggal_antar' => '2027-01-10'], 'tanggal_antar'],
            'format tanggal salah' => [['tanggal_antar' => '11/12/2026'], 'tanggal_antar'],
        ];
    }

    #[DataProvider('dataTidakValid')]
    public function test_data_tidak_valid_ditolak(array $ubah, string $kolom): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan($ubah))
            ->assertSessionHasErrors($kolom);

        $this->assertSame(0, Pesanan::count());
        $this->assertSame([$this->ayam->id => 2, $this->nasi->id => 1], session('keranjang'));
    }

    /** @return array<string, array{0: string}> */
    public static function nomorHpValid(): array
    {
        return [
            'dengan tanda hubung' => ['0812-3456-7890'],
            'dengan kode negara plus' => ['+62 812-3456-7890'],
            'dengan kode negara tanpa plus' => ['6281234567890'],
            'dengan kurung dan spasi' => ['(0812) 3456 7890'],
        ];
    }

    #[DataProvider('nomorHpValid')]
    public function test_nomor_hp_dinormalisasi_sebelum_disimpan(string $masukan): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan(['no_hp' => $masukan]))
            ->assertSessionHasNoErrors();

        $this->assertSame('081234567890', Pesanan::firstOrFail()->no_hp);
    }

    /** @return array<string, array{0: string}> */
    public static function tanggalTepi(): array
    {
        return [
            'besok' => ['2026-12-11'],
            'hari ke-30' => ['2027-01-09'],
        ];
    }

    #[DataProvider('tanggalTepi')]
    public function test_tanggal_di_batas_diterima(string $tanggal): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan(['tanggal_antar' => $tanggal]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Pesanan::count());
    }

    public function test_pesanan_dibatalkan_seluruhnya_jika_pembuatan_detail_gagal(): void
    {
        session($this->isiKeranjang());
        $rincian = app(Keranjang::class)->rincian();

        DetailPesanan::creating(function () {
            throw new RuntimeException('Simulasi kegagalan.');
        });

        try {
            app(PembuatPesanan::class)->buat($this->dataPemesan(), $rincian);
            $this->fail('Seharusnya melempar exception.');
        } catch (RuntimeException) {
            // Diharapkan.
        }

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(0, DetailPesanan::count());
    }

    public function test_checkout_dibatasi_jumlah_percobaannya(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('checkout.store'), []);
        }

        $this->post(route('checkout.store'), [])->assertStatus(429);
    }

    public function test_halaman_keranjang_menampilkan_form_data_pemesan(): void
    {
        $this->withSession($this->isiKeranjang())
            ->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Data pemesan')
            ->assertSee('Buat pesanan')
            ->assertSee('name="tanggal_antar"', false)
            ->assertSee('min="2026-12-11"', false)
            ->assertSee('max="2027-01-09"', false);
    }

    public function test_halaman_berhasil_menampilkan_kode_total_dan_cara_bayar(): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan());

        $pesanan = Pesanan::firstOrFail();

        $this->withSession(['pesanan_terakhir' => $pesanan->kode_pesanan])
            ->get(route('pesanan.berhasil'))
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Rp94.000')
            ->assertSee('Ayam Quinoa')
            ->assertSee('Menunggu pembayaran')
            ->assertSee(config('sehatku.rekening'))
            ->assertSee('wa.me/6281234567890?text=', false);
    }

    public function test_halaman_berhasil_tanpa_pesanan_di_sesi_dialihkan_ke_beranda(): void
    {
        $this->get(route('pesanan.berhasil'))->assertRedirect(route('beranda'));
    }

    public function test_input_pemesan_di_halaman_berhasil_di_escape(): void
    {
        $this->withSession($this->isiKeranjang())
            ->post(route('checkout.store'), $this->dataPemesan([
                'nama_pemesan' => '<script>alert(1)</script>',
                'alamat' => 'Jl. <b>Contoh</b> No. 12, Pekanbaru',
            ]));

        $pesanan = Pesanan::firstOrFail();

        $this->withSession(['pesanan_terakhir' => $pesanan->kode_pesanan])
            ->get(route('pesanan.berhasil'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Contoh</b>', false);
    }
}