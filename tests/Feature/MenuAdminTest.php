<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenuAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');
        Storage::fake('public');

        $this->admin = User::factory()->create();
        $this->kategori = Kategori::factory()->create(['nama' => 'Tinggi protein', 'slug' => 'tinggi-protein']);
    }

    private function dataMenu(array $ubah = []): array
    {
        return array_merge([
            'kategori_id' => $this->kategori->id,
            'nama' => 'Ayam Panggang Quinoa',
            'deskripsi' => 'Dada ayam panggang dengan quinoa.',
            'harga' => '32000',
            'kalori' => '380',
            'protein' => '32',
            'karbohidrat' => '38',
            'lemak' => '9',
            'is_active' => '1',
            'is_unggulan' => '0',
        ], $ubah);
    }

    private function menu(array $atribut = []): Menu
    {
        return Menu::factory()->for($this->kategori, 'kategori')->create($atribut);
    }

    // ---------- Akses ----------

    public function test_semua_rute_menu_admin_butuh_login(): void
    {
        $menu = $this->menu();

        $this->get(route('admin.menu.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.menu.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.menu.store'), $this->dataMenu())->assertRedirect(route('admin.login'));
        $this->get(route('admin.menu.edit', $menu))->assertRedirect(route('admin.login'));
        $this->put(route('admin.menu.update', $menu), $this->dataMenu())->assertRedirect(route('admin.login'));
        $this->patch(route('admin.menu.status', $menu))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.menu.destroy', $menu))->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('menu', 1);
        $this->assertTrue($menu->fresh()->is_active);
    }

    public function test_sidebar_menampilkan_tautan_menu(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('href="' . route('admin.menu.index') . '"', false);
    }

    // ---------- Daftar ----------

    public function test_daftar_menampilkan_menu_aktif_nonaktif_dan_unggulan(): void
    {
        $this->menu(['nama' => 'Menu Aktif', 'is_unggulan' => true]);
        $this->menu(['nama' => 'Menu Tersembunyi', 'is_active' => false]);

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertSee('Menu Aktif')
            ->assertSee('Menu Tersembunyi')
            ->assertSee('>Aktif</span>', false)
            ->assertSee('>Nonaktif</span>', false)
            ->assertSee('>Unggulan</span>', false)
            ->assertSee('Tambah menu');
    }

    public function test_daftar_mendukung_pencarian_dan_filter_kategori(): void
    {
        $vegan = Kategori::factory()->create(['nama' => 'Vegetarian', 'slug' => 'vegetarian']);
        $this->menu(['nama' => 'Ayam Quinoa']);
        Menu::factory()->for($vegan, 'kategori')->create(['nama' => 'Tahu Panggang']);

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index', ['q' => 'tahu']))
            ->assertOk()
            ->assertSee('Tahu Panggang')
            ->assertDontSee('Ayam Quinoa');

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index', ['kategori' => 'vegetarian']))
            ->assertOk()
            ->assertSee('Tahu Panggang')
            ->assertDontSee('Ayam Quinoa');

        $this->actingAs($this->admin)
            ->get('/admin/menu?q[]=a&kategori[]=b')
            ->assertOk();
    }

    public function test_daftar_dipecah_per_halaman(): void
    {
        config(['sehatku.menu_admin_per_halaman' => 2]);

        foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
            $this->menu(['nama' => "Menu {$huruf}"]);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertSee('Menu A')
            ->assertSee('Menu B')
            ->assertDontSee('Menu C')
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Menu C')
            ->assertDontSee('Menu A');
    }

    public function test_menu_yang_pernah_dipesan_tidak_punya_tombol_hapus(): void
    {
        $menu = $this->menu();
        $bebas = $this->menu();
        DetailPesanan::factory()->for($menu, 'menu')->for(Pesanan::factory()->create(), 'pesanan')->create();

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertSee('Pernah dipesan 1 kali')
            ->assertDontSee('action="' . route('admin.menu.destroy', $menu) . '"', false)
            ->assertSee('action="' . route('admin.menu.destroy', $bebas) . '"', false);
    }

    public function test_daftar_memuat_relasi_tanpa_query_berulang(): void
    {
        foreach (Kategori::factory()->count(3)->create() as $kategori) {
            Menu::factory()->count(2)->for($kategori, 'kategori')->create();
        }

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.menu.index'))->assertOk();

        $this->assertLessThanOrEqual(6, count(DB::getQueryLog()));
    }

    public function test_nama_menu_di_escape_pada_daftar_dan_form_ubah(): void
    {
        $menu = $this->menu(['nama' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($this->admin)
            ->get(route('admin.menu.edit', $menu))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------- Form ----------

    public function test_form_tambah_menampilkan_semua_isian(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.menu.create'))
            ->assertOk()
            ->assertSee('Tambah menu')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Tinggi protein')
            ->assertSee('name="galeri[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('data-gizi-hint', false)
            ->assertSee('Simpan menu')
            ->assertSee('Batal');
    }

    public function test_form_ubah_menampilkan_data_dan_foto_saat_ini(): void
    {
        $menu = $this->menu(['nama' => 'Ayam Quinoa', 'protein' => 9.5, 'foto_utama' => 'menu/utama.jpg']);
        $menu->foto()->create(['path' => 'menu/g1.jpg']);

        $this->actingAs($this->admin)
            ->get(route('admin.menu.edit', $menu))
            ->assertOk()
            ->assertSee('Ubah menu')
            ->assertSee('value="Ayam Quinoa"', false)
            ->assertSee('value="9,5"', false)
            ->assertSee('storage/menu/utama.jpg', false)
            ->assertSee('storage/menu/g1.jpg', false)
            ->assertSee('Hapus foto utama')
            ->assertSee('name="hapus_foto[]"', false);
    }

    public function test_halaman_ubah_untuk_menu_yang_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin)->get('/admin/menu/9999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/menu/abc/edit')->assertNotFound();
    }

    // ---------- Tambah ----------

    public function test_tambah_menu_tanpa_foto(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.menu.create'))
            ->post(route('admin.menu.store'), $this->dataMenu())
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', 'Menu "Ayam Panggang Quinoa" ditambahkan.');

        $menu = Menu::firstOrFail();

        $this->assertSame('Ayam Panggang Quinoa', $menu->nama);
        $this->assertSame($this->kategori->id, $menu->kategori_id);
        $this->assertSame(32000, $menu->harga);
        $this->assertSame(380, $menu->kalori);
        $this->assertEquals(32, $menu->protein);
        $this->assertEquals(38, $menu->karbohidrat);
        $this->assertEquals(9, $menu->lemak);
        $this->assertTrue($menu->is_active);
        $this->assertFalse($menu->is_unggulan);
        $this->assertNull($menu->foto_utama);
    }

    public function test_tambah_menu_dengan_foto_utama_dan_galeri(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu([
                'foto_utama' => UploadedFile::fake()->image('utama.jpg', 800, 600),
                'galeri' => [
                    UploadedFile::fake()->image('g1.png', 400, 400),
                    UploadedFile::fake()->image('g2.jpg', 400, 400),
                ],
            ]))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHasNoErrors();

        $menu = Menu::with('foto')->firstOrFail();

        $this->assertStringStartsWith('menu/', $menu->foto_utama);
        $this->assertCount(2, $menu->foto);
        $this->assertCount(3, Storage::disk('public')->allFiles());

        Storage::disk('public')->assertExists($menu->foto_utama);
        foreach ($menu->foto as $foto) {
            Storage::disk('public')->assertExists($foto->path);
        }

        $this->get(route('menu.show', $menu))
            ->assertOk()
            ->assertSee('storage/' . $menu->foto_utama, false)
            ->assertSee('data-galeri-thumb', false);
    }

    public function test_nama_berkas_tidak_memakai_nama_dari_pengguna(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu([
                'foto_utama' => UploadedFile::fake()->image('../../rahasia.png', 300, 300),
            ]));

        $path = Menu::firstOrFail()->foto_utama;

        $this->assertStringNotContainsString('rahasia', $path);
        $this->assertStringNotContainsString('..', $path);
    }

    public function test_desimal_dengan_koma_diterima(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu(['protein' => '9,5', 'lemak' => '1,5']))
            ->assertSessionHasNoErrors();

        $menu = Menu::firstOrFail();

        $this->assertEquals(9.5, $menu->protein);
        $this->assertEquals(1.5, $menu->lemak);
    }

    public function test_menu_aktif_yang_baru_tampil_di_katalog_publik(): void
    {
        $this->actingAs($this->admin)->post(route('admin.menu.store'), $this->dataMenu());

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertViewHas(
                'daftarMenu',
                fn ($daftar) => $daftar->total() === 1
                    && $daftar->getCollection()->first()->nama === 'Ayam Panggang Quinoa'
            );
    }

    // ---------- Validasi data ----------

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function dataTidakValid(): array
    {
        return [
            'nama kosong' => [['nama' => ''], 'nama'],
            'nama terlalu pendek' => [['nama' => 'Ab'], 'nama'],
            'kategori tidak ada' => [['kategori_id' => '9999'], 'kategori_id'],
            'kategori kosong' => [['kategori_id' => ''], 'kategori_id'],
            'harga di bawah batas' => [['harga' => '500'], 'harga'],
            'harga desimal' => [['harga' => '1500.5'], 'harga'],
            'harga bukan angka' => [['harga' => 'abc'], 'harga'],
            'kalori nol' => [['kalori' => '0'], 'kalori'],
            'kalori terlalu besar' => [['kalori' => '3001'], 'kalori'],
            'protein negatif' => [['protein' => '-1'], 'protein'],
            'protein terlalu besar' => [['protein' => '301'], 'protein'],
            'lemak dua desimal' => [['lemak' => '1.55'], 'lemak'],
            'karbohidrat kosong' => [['karbohidrat' => ''], 'karbohidrat'],
            'deskripsi terlalu panjang' => [['deskripsi' => str_repeat('a', 1001)], 'deskripsi'],
        ];
    }

    #[DataProvider('dataTidakValid')]
    public function test_data_tidak_valid_ditolak(array $ubah, string $kolom): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu($ubah))
            ->assertSessionHasErrors($kolom);

        $this->assertDatabaseCount('menu', 0);
    }

    public function test_nama_menu_yang_sama_ditolak_tetapi_menyimpan_diri_sendiri_boleh(): void
    {
        $menu = $this->menu(['nama' => 'Ayam Panggang Quinoa']);

        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu())
            ->assertSessionHasErrors('nama');

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('menu', 1);
    }

    // ---------- Validasi foto ----------

    public function test_foto_utama_berbentuk_teks_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu(['foto_utama' => 'menu/hack.jpg']))
            ->assertSessionHasErrors('foto_utama');

        $this->assertDatabaseCount('menu', 0);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function berkasFotoTidakValid(): array
    {
        return [
            'pdf' => ['dokumen.pdf', 'application/pdf'],
            'teks' => ['catatan.txt', 'text/plain'],
            'svg' => ['gambar.svg', 'image/svg+xml'],
            'skrip php bernama jpg' => ['shell.jpg', 'text/x-php'],
        ];
    }

    #[DataProvider('berkasFotoTidakValid')]
    public function test_jenis_berkas_selain_jpg_dan_png_ditolak(string $nama, string $mime): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu([
                'foto_utama' => UploadedFile::fake()->create($nama, 100, $mime),
            ]))
            ->assertSessionHasErrors('foto_utama');

        $this->assertDatabaseCount('menu', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_foto_lebih_dari_batas_ukuran_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu([
                'foto_utama' => UploadedFile::fake()->image('besar.jpg', 100, 100)->size(3000),
            ]))
            ->assertSessionHasErrors('foto_utama');

        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_foto_galeri_tidak_valid_ditolak_per_item_dan_tidak_ada_yang_tersimpan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu([
                'galeri' => [
                    UploadedFile::fake()->image('baik.jpg', 300, 300),
                    UploadedFile::fake()->create('buruk.pdf', 100, 'application/pdf'),
                ],
            ]))
            ->assertSessionHasErrors('galeri.1');

        $this->assertDatabaseCount('menu', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_jumlah_galeri_dibatasi(): void
    {
        config(['sehatku.maks_galeri' => 2]);

        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu([
                'galeri' => [
                    UploadedFile::fake()->image('a.jpg', 300, 300),
                    UploadedFile::fake()->image('b.jpg', 300, 300),
                    UploadedFile::fake()->image('c.jpg', 300, 300),
                ],
            ]))
            ->assertSessionHasErrors('galeri');

        $this->assertDatabaseCount('menu', 0);
    }

    // ---------- Ubah ----------

    public function test_ubah_menu_memperbarui_data(): void
    {
        $menu = $this->menu(['nama' => 'Nama Lama', 'harga' => 20000]);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu([
                'nama' => 'Nama Baru',
                'harga' => '25000',
                'is_unggulan' => '1',
                'is_active' => '0',
            ]))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('sukses', 'Menu "Nama Baru" diperbarui.');

        $menu->refresh();

        $this->assertSame('Nama Baru', $menu->nama);
        $this->assertSame(25000, $menu->harga);
        $this->assertTrue($menu->is_unggulan);
        $this->assertFalse($menu->is_active);
    }

    public function test_ganti_foto_utama_menghapus_berkas_lama(): void
    {
        Storage::disk('public')->put('menu/lama.jpg', 'isi lama');
        $menu = $this->menu(['foto_utama' => 'menu/lama.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu([
                'foto_utama' => UploadedFile::fake()->image('baru.png', 400, 400),
            ]))
            ->assertSessionHasNoErrors();

        $baru = $menu->fresh()->foto_utama;

        $this->assertNotSame('menu/lama.jpg', $baru);
        Storage::disk('public')->assertMissing('menu/lama.jpg');
        Storage::disk('public')->assertExists($baru);
    }

    public function test_tanpa_berkas_baru_foto_utama_tetap(): void
    {
        Storage::disk('public')->put('menu/tetap.jpg', 'isi');
        $menu = $this->menu(['foto_utama' => 'menu/tetap.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu())
            ->assertSessionHasNoErrors();

        $this->assertSame('menu/tetap.jpg', $menu->fresh()->foto_utama);
        Storage::disk('public')->assertExists('menu/tetap.jpg');
    }

    public function test_hapus_foto_utama_lewat_centang(): void
    {
        Storage::disk('public')->put('menu/utama.jpg', 'isi');
        $menu = $this->menu(['foto_utama' => 'menu/utama.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu(['hapus_foto_utama' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNull($menu->fresh()->foto_utama);
        Storage::disk('public')->assertMissing('menu/utama.jpg');
    }

    public function test_tambah_galeri_dan_hapus_foto_terpilih_saat_ubah(): void
    {
        $menu = $this->menu();
        Storage::disk('public')->put('menu/g1.jpg', 'a');
        Storage::disk('public')->put('menu/g2.jpg', 'b');
        $f1 = $menu->foto()->create(['path' => 'menu/g1.jpg']);
        $menu->foto()->create(['path' => 'menu/g2.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu([
                'hapus_foto' => [$f1->id],
                'galeri' => [UploadedFile::fake()->image('baru.jpg', 300, 300)],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $menu->foto()->count());
        $this->assertDatabaseMissing('foto_menu', ['id' => $f1->id]);
        Storage::disk('public')->assertMissing('menu/g1.jpg');
        Storage::disk('public')->assertExists('menu/g2.jpg');
    }

    public function test_foto_milik_menu_lain_tidak_bisa_dihapus(): void
    {
        $menu = $this->menu();
        $lain = $this->menu();
        Storage::disk('public')->put('menu/milik-lain.jpg', 'x');
        $fotoLain = $lain->foto()->create(['path' => 'menu/milik-lain.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu(['hapus_foto' => [$fotoLain->id]]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('foto_menu', ['id' => $fotoLain->id]);
        Storage::disk('public')->assertExists('menu/milik-lain.jpg');
    }

    public function test_total_galeri_dihitung_dari_foto_yang_sudah_ada(): void
    {
        config(['sehatku.maks_galeri' => 2]);

        $menu = $this->menu();
        $f1 = $menu->foto()->create(['path' => 'menu/g1.jpg']);
        $menu->foto()->create(['path' => 'menu/g2.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu([
                'galeri' => [UploadedFile::fake()->image('baru.jpg', 300, 300)],
            ]))
            ->assertSessionHasErrors('galeri');

        $this->assertSame(2, $menu->foto()->count());

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu([
                'hapus_foto' => [$f1->id],
                'galeri' => [UploadedFile::fake()->image('baru.jpg', 300, 300)],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $menu->foto()->count());
    }

    // ---------- Status dan hapus ----------

    public function test_ubah_status_menyembunyikan_dan_menampilkan_menu_di_katalog(): void
    {
        $menu = $this->menu(['nama' => 'Menu Uji Status']);

        $this->actingAs($this->admin)
            ->from(route('admin.menu.index'))
            ->patch(route('admin.menu.status', $menu))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('sukses');

        $this->assertFalse($menu->fresh()->is_active);

        // Yang diperiksa adalah daftar menu yang dikirim ke halaman, bukan teks halaman:
        // pesan sukses di atas memuat nama menu dan ikut tampil di halaman berikutnya.
        $this->get(route('menu.index'))
            ->assertOk()
            ->assertViewHas('daftarMenu', fn ($daftar) => $daftar->total() === 0)
            ->assertSee('Menu tidak ditemukan');

        $this->get(route('menu.show', $menu))->assertNotFound();

        $this->actingAs($this->admin)->patch(route('admin.menu.status', $menu));

        $this->assertTrue($menu->fresh()->is_active);

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertViewHas(
                'daftarMenu',
                fn ($daftar) => $daftar->total() === 1
                    && $daftar->getCollection()->first()->is($menu)
            );
    }

    public function test_hapus_menu_tanpa_pesanan_menghapus_data_dan_seluruh_foto(): void
    {
        Storage::disk('public')->put('menu/utama.jpg', 'a');
        Storage::disk('public')->put('menu/g1.jpg', 'b');
        $menu = $this->menu(['nama' => 'Menu Hapus', 'foto_utama' => 'menu/utama.jpg']);
        $menu->foto()->create(['path' => 'menu/g1.jpg']);

        $this->actingAs($this->admin)
            ->delete(route('admin.menu.destroy', $menu))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('sukses', 'Menu "Menu Hapus" dihapus.');

        $this->assertModelMissing($menu);
        $this->assertDatabaseCount('foto_menu', 0);
        Storage::disk('public')->assertMissing('menu/utama.jpg');
        Storage::disk('public')->assertMissing('menu/g1.jpg');
    }

    public function test_hapus_menu_yang_pernah_dipesan_ditolak(): void
    {
        $menu = $this->menu(['nama' => 'Menu Laris']);
        DetailPesanan::factory()->for($menu, 'menu')->for(Pesanan::factory()->create(), 'pesanan')->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.menu.destroy', $menu))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('galat', fn ($pesan) => str_contains($pesan, 'sudah pernah dipesan'));

        $this->assertModelExists($menu);
    }

    // ---------- Peringatan kalori ----------

    public function test_peringatan_muncul_jika_kalori_menyimpang_dari_makro_tetapi_menu_tetap_tersimpan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu(['kalori' => '600']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('peringatan', fn ($pesan) => str_contains($pesan, '361') && str_contains($pesan, '600'));

        $this->assertDatabaseCount('menu', 1);
    }

    public function test_tanpa_peringatan_jika_kalori_sesuai_makro(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menu.store'), $this->dataMenu())
            ->assertSessionMissing('peringatan');
    }

    public function test_peringatan_juga_muncul_saat_ubah(): void
    {
        $menu = $this->menu();

        $this->actingAs($this->admin)
            ->put(route('admin.menu.update', $menu), $this->dataMenu(['kalori' => '100']))
            ->assertSessionHas('peringatan');
    }
}