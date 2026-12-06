<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DetailMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_menu_menampilkan_informasi_lengkap(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Tinggi protein']);
        $menu = Menu::factory()->for($kategori, 'kategori')->create([
            'nama' => 'Ayam Panggang Quinoa',
            'deskripsi' => 'Dada ayam panggang dengan quinoa.',
            'harga' => 32000,
            'kalori' => 380,
            'protein' => 32,
            'karbohidrat' => 38,
            'lemak' => 9.5,
        ]);

        $this->get(route('menu.show', $menu))
            ->assertOk()
            ->assertSee('Ayam Panggang Quinoa')
            ->assertSee('Dada ayam panggang dengan quinoa.')
            ->assertSee('Rp32.000')
            ->assertSee('380 kkal')
            ->assertSee('Tinggi protein')
            ->assertSee('32 g')
            ->assertSee('38 g')
            ->assertSee('9,5 g');
    }

    public function test_galeri_foto_tampil_jika_ada(): void
    {
        $menu = Menu::factory()->create();
        $menu->foto()->create(['path' => 'menu/galeri-1.jpg']);
        $menu->foto()->create(['path' => 'menu/galeri-2.jpg']);

        $this->get(route('menu.show', $menu))
            ->assertOk()
            ->assertSee('storage/menu/galeri-1.jpg', false)
            ->assertSee('storage/menu/galeri-2.jpg', false);
    }

    public function test_galeri_tidak_tampil_jika_tidak_ada_foto_tambahan(): void
    {
        $menu = Menu::factory()->create();

        $this->get(route('menu.show', $menu))
            ->assertOk()
            ->assertDontSee('data-galeri-thumb', false);
    }

    public function test_menu_nonaktif_mengembalikan_404(): void
    {
        $menu = Menu::factory()->nonaktif()->create();

        $this->get(route('menu.show', $menu))->assertNotFound();
    }

    public function test_menu_yang_tidak_ada_mengembalikan_404(): void
    {
        $this->get('/menu/9999')->assertNotFound();
        $this->get('/menu/bukan-angka')->assertNotFound();
    }

    public function test_detail_memuat_relasi_tanpa_query_berulang(): void
    {
        $menu = Menu::factory()->create();
        $menu->foto()->create(['path' => 'menu/a.jpg']);
        $menu->foto()->create(['path' => 'menu/b.jpg']);
        $menu->foto()->create(['path' => 'menu/c.jpg']);

        DB::enableQueryLog();
        $this->get(route('menu.show', $menu))->assertOk();

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }
}