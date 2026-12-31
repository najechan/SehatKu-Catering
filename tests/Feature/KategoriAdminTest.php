<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KategoriAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');

        $this->admin = User::factory()->create();
    }

    public function test_semua_rute_kategori_butuh_login(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);

        $this->get(route('admin.kategori.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.kategori.store'), ['nama' => 'Baru'])->assertRedirect(route('admin.login'));
        $this->get(route('admin.kategori.edit', $kategori))->assertRedirect(route('admin.login'));
        $this->put(route('admin.kategori.update', $kategori), ['nama' => 'Ubah'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.kategori.destroy', $kategori))->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('kategori', ['id' => $kategori->id, 'nama' => 'Rendah kalori']);
        $this->assertDatabaseCount('kategori', 1);
    }

    public function test_daftar_menampilkan_nama_slug_jumlah_menu_dan_form_tambah(): void
    {
        $rendah = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);
        Kategori::factory()->create(['nama' => 'Vegetarian', 'slug' => 'vegetarian']);
        Menu::factory()->count(2)->for($rendah, 'kategori')->create();
        Menu::factory()->nonaktif()->for($rendah, 'kategori')->create();

        $this->actingAs($this->admin)
            ->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertSee('Kategori menu')
            ->assertSee('Rendah kalori')
            ->assertSee('rendah-kalori')
            ->assertSee('Vegetarian')
            ->assertSee('>3</td>', false)
            ->assertSee('>0</td>', false)
            ->assertSee('Tambah kategori')
            ->assertSee('Simpan kategori')
            ->assertSee('href="' . route('admin.kategori.index') . '"', false);
    }

    public function test_kategori_yang_dipakai_menu_menampilkan_hapus_nonaktif(): void
    {
        $kategori = Kategori::factory()->create();
        Menu::factory()->count(2)->for($kategori, 'kategori')->create();

        $this->actingAs($this->admin)
            ->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertSee('Masih dipakai 2 menu')
            ->assertDontSee('action="' . route('admin.kategori.destroy', $kategori) . '"', false);
    }

    public function test_daftar_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertSee('Belum ada kategori.');
    }

    public function test_nama_kategori_di_escape(): void
    {
        Kategori::factory()->create(['nama' => '<script>alert(1)</script>', 'slug' => 'xss']);

        $this->actingAs($this->admin)
            ->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_daftar_tidak_menjalankan_query_berulang(): void
    {
        foreach (Kategori::factory()->count(5)->create() as $kategori) {
            Menu::factory()->count(2)->for($kategori, 'kategori')->create();
        }

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.kategori.index'))->assertOk();

        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_tambah_kategori_membuat_slug_otomatis(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.kategori.index'))
            ->post(route('admin.kategori.store'), ['nama' => 'Paket Harian Sehat'])
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', 'Kategori "Paket Harian Sehat" ditambahkan.');

        $this->assertDatabaseHas('kategori', ['nama' => 'Paket Harian Sehat', 'slug' => 'paket-harian-sehat']);
    }

    /** @return array<string, array{0: mixed}> */
    public static function namaTidakValid(): array
    {
        return [
            'kosong' => [''],
            'satu karakter' => ['A'],
            'lebih dari 100 karakter' => [str_repeat('a', 101)],
            'hanya simbol' => ['!!!'],
            'berbentuk array' => [['x']],
        ];
    }

    #[DataProvider('namaTidakValid')]
    public function test_nama_tidak_valid_ditolak(mixed $nama): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.kategori.store'), ['nama' => $nama])
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('kategori', 0);
    }

    public function test_nama_yang_sama_atau_serupa_ditolak(): void
    {
        Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);

        foreach (['Rendah kalori', 'RENDAH KALORI', 'Rendah  kalori'] as $nama) {
            $this->actingAs($this->admin)
                ->post(route('admin.kategori.store'), ['nama' => $nama])
                ->assertSessionHasErrors(['nama' => 'Sudah ada kategori dengan nama yang sama atau serupa.']);
        }

        $this->assertDatabaseCount('kategori', 1);
    }

    public function test_halaman_ubah_menampilkan_nama_saat_ini(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Vegetarian', 'slug' => 'vegetarian']);

        $this->actingAs($this->admin)
            ->get(route('admin.kategori.edit', $kategori))
            ->assertOk()
            ->assertSee('Ubah kategori')
            ->assertSee('value="Vegetarian"', false)
            ->assertSee('Slug saat ini: vegetarian');
    }

    public function test_halaman_ubah_untuk_kategori_yang_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin)->get('/admin/kategori/9999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/kategori/abc/edit')->assertNotFound();
    }

    public function test_ubah_nama_memperbarui_slug_dan_menjaga_menu_tetap_terhubung(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);
        $menu = Menu::factory()->for($kategori, 'kategori')->create();

        $this->actingAs($this->admin)
            ->put(route('admin.kategori.update', $kategori), ['nama' => 'Diet Ringan'])
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('sukses', 'Kategori "Diet Ringan" diperbarui.');

        $this->assertDatabaseHas('kategori', ['id' => $kategori->id, 'nama' => 'Diet Ringan', 'slug' => 'diet-ringan']);
        $this->assertSame($kategori->id, $menu->fresh()->kategori_id);
    }

    public function test_menyimpan_dengan_nama_yang_sama_diperbolehkan(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Vegetarian', 'slug' => 'vegetarian']);

        $this->actingAs($this->admin)
            ->put(route('admin.kategori.update', $kategori), ['nama' => 'Vegetarian'])
            ->assertSessionHasNoErrors();
    }

    public function test_ubah_menjadi_nama_kategori_lain_ditolak(): void
    {
        Kategori::factory()->create(['nama' => 'Vegetarian', 'slug' => 'vegetarian']);
        $kategori = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);

        $this->actingAs($this->admin)
            ->put(route('admin.kategori.update', $kategori), ['nama' => 'vegetarian'])
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseHas('kategori', ['id' => $kategori->id, 'nama' => 'Rendah kalori']);
    }

    public function test_hapus_kategori_tanpa_menu_berhasil(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Paket Harian', 'slug' => 'paket-harian']);

        $this->actingAs($this->admin)
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('sukses', 'Kategori "Paket Harian" dihapus.');

        $this->assertModelMissing($kategori);
    }

    public function test_hapus_kategori_yang_masih_punya_menu_ditolak(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);
        Menu::factory()->for($kategori, 'kategori')->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('galat', fn ($pesan) => str_contains($pesan, 'masih dipakai 1 menu'));

        $this->assertModelExists($kategori);
    }

    public function test_menu_nonaktif_juga_menahan_penghapusan_kategori(): void
    {
        $kategori = Kategori::factory()->create();
        Menu::factory()->nonaktif()->for($kategori, 'kategori')->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertSessionHas('galat');

        $this->assertModelExists($kategori);
    }
}