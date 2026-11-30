<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    private function buatMenu(string $nama, array $atribut = []): Menu
    {
        $kategori = Kategori::firstOrCreate(
            ['slug' => 'tinggi-protein'],
            ['nama' => 'Tinggi protein']
        );

        return Menu::create(array_merge([
            'kategori_id' => $kategori->id,
            'nama' => $nama,
            'harga' => 32000,
            'kalori' => 380,
            'is_active' => true,
            'is_unggulan' => false,
        ], $atribut));
    }

    public function test_beranda_hanya_menampilkan_menu_unggulan_yang_aktif(): void
    {
        $this->buatMenu('Ayam Unggulan', ['is_unggulan' => true]);
        $this->buatMenu('Menu Biasa');
        $this->buatMenu('Unggulan Nonaktif', ['is_unggulan' => true, 'is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Ayam Unggulan')
            ->assertSee('Rp32.000')
            ->assertSee('380 kkal')
            ->assertDontSee('Menu Biasa')
            ->assertDontSee('Unggulan Nonaktif');
    }

    public function test_beranda_tetap_tampil_tanpa_menu_unggulan(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada menu unggulan.');
    }
}