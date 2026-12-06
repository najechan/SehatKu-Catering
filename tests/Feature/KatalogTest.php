<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_hanya_menampilkan_menu_aktif(): void
    {
        Menu::factory()->create(['nama' => 'Ayam Quinoa']);
        Menu::factory()->nonaktif()->create(['nama' => 'Menu Tersembunyi']);

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Ayam Quinoa')
            ->assertDontSee('Menu Tersembunyi');
    }

    public function test_pencarian_berdasarkan_nama(): void
    {
        Menu::factory()->create(['nama' => 'Salad Tuna']);
        Menu::factory()->create(['nama' => 'Oatmeal Berry']);

        $this->get(route('menu.index', ['q' => 'tuna']))
            ->assertOk()
            ->assertSee('Salad Tuna')
            ->assertDontSee('Oatmeal Berry');
    }

    public function test_filter_berdasarkan_kategori(): void
    {
        $rendah = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);
        $vegan = Kategori::factory()->create(['nama' => 'Vegetarian', 'slug' => 'vegetarian']);
        Menu::factory()->for($rendah, 'kategori')->create(['nama' => 'Sup Ayam']);
        Menu::factory()->for($vegan, 'kategori')->create(['nama' => 'Tahu Panggang']);

        $this->get(route('menu.index', ['kategori' => 'rendah-kalori']))
            ->assertOk()
            ->assertSee('Sup Ayam')
            ->assertDontSee('Tahu Panggang');
    }

    public function test_paginasi_membagi_daftar_menu(): void
    {
        config(['sehatku.menu_per_halaman' => 2]);

        foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
            Menu::factory()->create(['nama' => "Menu $huruf"]);
        }

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Menu A')
            ->assertSee('Menu B')
            ->assertDontSee('Menu C')
            ->assertSee('page=2');

        $this->get(route('menu.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Menu C')
            ->assertSee('Menu D')
            ->assertDontSee('Menu A');
    }

    public function test_pencarian_tetap_ada_di_tautan_halaman_berikutnya(): void
    {
        config(['sehatku.menu_per_halaman' => 2]);

        foreach (['A', 'B', 'C'] as $huruf) {
            Menu::factory()->create(['nama' => "Menu $huruf"]);
        }

        $this->get(route('menu.index', ['q' => 'Menu']))
            ->assertOk()
            ->assertSee('q=Menu');
    }

    public function test_karakter_khusus_pencarian_dibaca_apa_adanya(): void
    {
        Menu::factory()->create(['nama' => 'Ayam Quinoa']);

        $this->get(route('menu.index', ['q' => '%']))
            ->assertOk()
            ->assertSee('Menu tidak ditemukan');

        $this->get(route('menu.index', ['q' => '_']))
            ->assertOk()
            ->assertSee('Menu tidak ditemukan');
    }

    public function test_parameter_berbentuk_array_tidak_menyebabkan_error(): void
    {
        $this->get('/menu?q[]=a&kategori[]=b')->assertOk();
    }

    public function test_katalog_memuat_relasi_tanpa_query_berulang(): void
    {
        Menu::factory()->count(6)->create();

        DB::enableQueryLog();
        $this->get(route('menu.index'))->assertOk();

        $this->assertLessThanOrEqual(5, count(DB::getQueryLog()));
    }
}