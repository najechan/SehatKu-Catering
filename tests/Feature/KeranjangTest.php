<?php

namespace Tests\Feature;

use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KeranjangTest extends TestCase
{
    use RefreshDatabase;

    public function test_tambah_menyimpan_id_dan_jumlah_lalu_kembali_ke_halaman_asal(): void
    {
        $menu = Menu::factory()->create(['nama' => 'Ayam Quinoa']);

        $this->from(route('menu.index'))
            ->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 2])
            ->assertRedirect(route('menu.index'))
            ->assertSessionHas('sukses')
            ->assertSessionHas('keranjang', [$menu->id => 2]);
    }

    public function test_menu_yang_sama_ditambahkan_berkali_kali_dijumlahkan(): void
    {
        $menu = Menu::factory()->create();

        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 2]);
        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 1]);

        $this->assertSame([$menu->id => 3], session('keranjang'));
    }

    public function test_jumlah_dibatasi_maksimal_per_menu(): void
    {
        config(['sehatku.maks_porsi_per_menu' => 5]);
        $menu = Menu::factory()->create();

        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 3]);
        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 4])
            ->assertSessionHas('sukses', fn ($pesan) => str_contains($pesan, 'maksimal'));

        $this->assertSame([$menu->id => 5], session('keranjang'));
    }

    public function test_harga_dari_klien_diabaikan_dan_tidak_disimpan(): void
    {
        $menu = Menu::factory()->create(['harga' => 32000]);

        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 1, 'harga' => 1])
            ->assertSessionHas('keranjang', [$menu->id => 1]);

        $this->get(route('keranjang.index'))->assertSee('Rp32.000');
    }

    public function test_menu_nonaktif_tidak_bisa_ditambahkan(): void
    {
        $menu = Menu::factory()->nonaktif()->create();

        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => 1])
            ->assertSessionHasErrors(['menu_id'], null, 'keranjang')
            ->assertSessionMissing('keranjang');
    }

    public function test_menu_yang_tidak_ada_tidak_bisa_ditambahkan(): void
    {
        $this->post(route('keranjang.tambah'), ['menu_id' => 9999, 'jumlah' => 1])
            ->assertSessionHasErrors(['menu_id'], null, 'keranjang');
    }

    /** @return array<string, array{0: mixed}> */
    public static function jumlahTidakValid(): array
    {
        return [
            'nol' => ['0'],
            'melebihi batas' => ['21'],
            'bukan angka' => ['abc'],
            'kosong' => [''],
            'desimal' => ['1.5'],
        ];
    }

    #[DataProvider('jumlahTidakValid')]
    public function test_jumlah_tidak_valid_ditolak(string $jumlah): void
    {
        $menu = Menu::factory()->create();

        $this->post(route('keranjang.tambah'), ['menu_id' => $menu->id, 'jumlah' => $jumlah])
            ->assertSessionHasErrors(['jumlah'], null, 'keranjang')
            ->assertSessionMissing('keranjang');
    }

    public function test_halaman_keranjang_kosong(): void
    {
        $this->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Keranjang Anda masih kosong');
    }

    public function test_halaman_keranjang_menampilkan_rincian_dan_total_sesuai_prototipe(): void
    {
        $ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa', 'harga' => 32000, 'kalori' => 380]);
        $nasi = Menu::factory()->create(['nama' => 'Nasi Merah', 'harga' => 30000, 'kalori' => 450]);

        $this->withSession(['keranjang' => [$ayam->id => 2, $nasi->id => 1]])
            ->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Ayam Quinoa')
            ->assertSee('Nasi Merah')
            ->assertSee('Rp64.000')
            ->assertSee('760 kkal')
            ->assertSee('Rp30.000')
            ->assertSee('450 kkal')
            ->assertSee('Rp94.000')
            ->assertSee('1.210 kkal');
    }

    public function test_badge_navbar_menghitung_jumlah_jenis_menu(): void
    {
        $a = Menu::factory()->create();
        $b = Menu::factory()->create();

        $this->withSession(['keranjang' => [$a->id => 2, $b->id => 1]])
            ->get(route('beranda'))
            ->assertSeeInOrder(['Keranjang', '>2</span>'], false);
    }

    public function test_ubah_jumlah(): void
    {
        $menu = Menu::factory()->create();

        $this->withSession(['keranjang' => [$menu->id => 1]])
            ->patch(route('keranjang.ubah', $menu->id), ['jumlah' => 4])
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('keranjang', [$menu->id => 4]);
    }

    public function test_ubah_menu_yang_tidak_ada_di_keranjang_ditolak(): void
    {
        $menu = Menu::factory()->create();

        $this->patch(route('keranjang.ubah', $menu->id), ['jumlah' => 2])
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('galat');
    }

    public function test_ubah_dengan_jumlah_tidak_valid_ditolak(): void
    {
        $menu = Menu::factory()->create();

        $this->withSession(['keranjang' => [$menu->id => 1]])
            ->patch(route('keranjang.ubah', $menu->id), ['jumlah' => 0])
            ->assertSessionHasErrors(['jumlah'], null, 'keranjang')
            ->assertSessionHas('keranjang', [$menu->id => 1]);
    }

    public function test_hapus_menu_dari_keranjang(): void
    {
        $a = Menu::factory()->create();
        $b = Menu::factory()->create();

        $this->withSession(['keranjang' => [$a->id => 1, $b->id => 2]])
            ->delete(route('keranjang.hapus', $a->id))
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('keranjang', [$b->id => 2]);
    }

    public function test_menu_nonaktif_dibuang_dari_keranjang_saat_halaman_dibuka(): void
    {
        $aktif = Menu::factory()->create();
        $nonaktif = Menu::factory()->nonaktif()->create();

        $this->withSession(['keranjang' => [$aktif->id => 1, $nonaktif->id => 2]])
            ->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Sebagian menu sudah tidak tersedia')
            ->assertSessionHas('keranjang', [$aktif->id => 1]);
    }

    public function test_halaman_keranjang_tidak_menjalankan_query_berulang(): void
    {
        $isi = [];
        foreach (Menu::factory()->count(5)->create() as $menu) {
            $isi[$menu->id] = 1;
        }

        DB::enableQueryLog();
        $this->withSession(['keranjang' => $isi])->get(route('keranjang.index'))->assertOk();

        $this->assertLessThanOrEqual(2, count(DB::getQueryLog()));
    }
}