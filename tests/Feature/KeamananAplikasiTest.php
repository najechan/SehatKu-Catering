<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as RuteLaravel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeamananAplikasiTest extends TestCase
{
    use RefreshDatabase;

    /** Rute yang memang terbuka untuk pelanggan tanpa login. */
    private const RUTE_PUBLIK = [
        'beranda', 'menu.index', 'menu.show',
        'kalkulator.index', 'kalkulator.hitung',
        'keranjang.index', 'keranjang.tambah', 'keranjang.ubah', 'keranjang.hapus',
        'checkout.store',
        'pesanan.berhasil', 'pesanan.cek', 'pesanan.verifikasi', 'pesanan.bukti',
    ];

    /** Rute admin yang hanya untuk tamu (belum login). */
    private const RUTE_TAMU_ADMIN = ['admin.login', 'admin.login.store'];

    /** Rute yang menerima input sensitif dan wajib dibatasi jumlah percobaannya. */
    private const RUTE_DIBATASI = ['checkout.store', 'pesanan.verifikasi', 'pesanan.bukti', 'admin.login.store'];

    private const PAYLOAD = '<script>alert(1)</script>';

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');
    }

    /** @return Collection<int, RuteLaravel> Semua rute yang ditangani controller aplikasi. */
    private function ruteAplikasi(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RuteLaravel $r) => str_starts_with($r->getActionName(), 'App\\Http\\Controllers\\'))
            ->values();
    }

    /** @return array{0: Kategori, 1: Menu, 2: Pesanan} */
    private function dataUji(): array
    {
        $kategori = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);
        $menu = Menu::factory()->for($kategori, 'kategori')->create();
        $pesanan = Pesanan::factory()->denganBukti()->create();

        return [$kategori, $menu, $pesanan];
    }

    /** @return list<array{0: string, 1: string, 2: array<string, mixed>}> [nama rute, metode, parameter] */
    private function matriksAdmin(Kategori $kategori, Menu $menu, Pesanan $pesanan): array
    {
        return [
            ['admin.dashboard', 'GET', []],
            ['admin.logout', 'POST', []],
            ['admin.kategori.index', 'GET', []],
            ['admin.kategori.store', 'POST', []],
            ['admin.kategori.edit', 'GET', ['kategori' => $kategori]],
            ['admin.kategori.update', 'PUT', ['kategori' => $kategori]],
            ['admin.kategori.destroy', 'DELETE', ['kategori' => $kategori]],
            ['admin.menu.index', 'GET', []],
            ['admin.menu.create', 'GET', []],
            ['admin.menu.store', 'POST', []],
            ['admin.menu.edit', 'GET', ['menu' => $menu]],
            ['admin.menu.update', 'PUT', ['menu' => $menu]],
            ['admin.menu.status', 'PATCH', ['menu' => $menu]],
            ['admin.menu.destroy', 'DELETE', ['menu' => $menu]],
            ['admin.pesanan.index', 'GET', []],
            ['admin.pesanan.show', 'GET', ['pesanan' => $pesanan]],
            ['admin.pesanan.bukti', 'GET', ['pesanan' => $pesanan]],
            ['admin.pesanan.status', 'PATCH', ['pesanan' => $pesanan]],
        ];
    }

    // ---------- Inventaris rute ----------

    public function test_setiap_rute_aplikasi_terklasifikasi_dan_terlindungi(): void
    {
        $rute = $this->ruteAplikasi();

        $this->assertNotEmpty($rute);

        $nama = $rute->map(fn (RuteLaravel $r) => $r->getName())->all();

        foreach (array_merge(self::RUTE_PUBLIK, self::RUTE_TAMU_ADMIN) as $diharapkan) {
            $this->assertContains($diharapkan, $nama, "Rute {$diharapkan} ada di daftar pengujian tetapi tidak terdaftar di aplikasi.");
        }

        foreach ($rute as $r) {
            $label = implode('|', $r->methods()) . ' /' . ltrim($r->uri(), '/');
            $middleware = $r->gatherMiddleware();

            $this->assertNotNull($r->getName(), "Rute {$label} belum diberi nama sehingga tidak bisa diklasifikasikan.");

            if (in_array($r->getName(), self::RUTE_TAMU_ADMIN, true)) {
                $this->assertStringStartsWith('admin/', $r->uri(), "Rute tamu {$label} harus berada di bawah /admin.");
                $this->assertContains('guest', $middleware, "Rute {$label} harus memakai middleware guest.");

                continue;
            }

            if (in_array($r->getName(), self::RUTE_PUBLIK, true)) {
                $this->assertStringStartsNotWith('admin', $r->uri(), "Rute publik {$label} berada di bawah /admin.");

                continue;
            }

            $this->assertStringStartsWith(
                'admin',
                $r->uri(),
                "Rute {$label} tidak ada di daftar publik dan bukan rute admin. Klasifikasikan di KeamananAplikasiTest."
            );
            $this->assertContains('auth', $middleware, "Rute admin {$label} tidak dilindungi middleware auth.");
        }
    }

    public function test_rute_yang_menerima_input_sensitif_dibatasi_jumlah_percobaannya(): void
    {
        foreach (self::RUTE_DIBATASI as $nama) {
            $rute = Route::getRoutes()->getByName($nama);

            $this->assertNotNull($rute, "Rute {$nama} tidak ditemukan.");

            $dibatasi = collect($rute->gatherMiddleware())->contains(
                fn ($m) => is_string($m) && str_starts_with($m, 'throttle:')
            );

            $this->assertTrue($dibatasi, "Rute {$nama} belum memakai middleware throttle.");
        }
    }

    // ---------- Matriks akses admin ----------

    public function test_matriks_pengujian_mencakup_seluruh_rute_admin(): void
    {
        [$kategori, $menu, $pesanan] = $this->dataUji();

        $dalamMatriks = collect($this->matriksAdmin($kategori, $menu, $pesanan))
            ->pluck(0)->sort()->values()->all();

        $diAplikasi = $this->ruteAplikasi()
            ->map(fn (RuteLaravel $r) => $r->getName())
            ->filter(fn ($n) => is_string($n) && str_starts_with($n, 'admin.') && ! in_array($n, self::RUTE_TAMU_ADMIN, true))
            ->sort()->values()->all();

        $this->assertSame(
            $diAplikasi,
            $dalamMatriks,
            'Daftar rute admin di matriksAdmin() tidak sama dengan rute yang terdaftar. Tambahkan rute baru ke matriks.'
        );
    }

    public function test_tamu_ditolak_di_semua_rute_admin_dan_data_tidak_berubah(): void
    {
        [$kategori, $menu, $pesanan] = $this->dataUji();

        foreach ($this->matriksAdmin($kategori, $menu, $pesanan) as [$nama, $metode, $parameter]) {
            $rute = Route::getRoutes()->getByName($nama);

            $this->assertNotNull($rute, "Rute {$nama} tidak ditemukan.");
            $this->assertContains($metode, $rute->methods(), "Metode {$metode} tidak cocok untuk rute {$nama}.");

            $uri = route($nama, $parameter);

            $html = $this->call($metode, $uri);
            $this->assertTrue(
                $html->isRedirect(route('admin.login')),
                "Tamu seharusnya dialihkan ke login pada {$metode} {$nama}, tetapi statusnya {$html->getStatusCode()}."
            );

            $json = $this->json($metode, $uri);
            $this->assertSame(401, $json->getStatusCode(), "Permintaan JSON ke {$nama} seharusnya 401.");
        }

        $this->assertSame(1, Kategori::count());
        $this->assertSame(1, Menu::count());
        $this->assertSame(1, Pesanan::count());
        $this->assertTrue($menu->fresh()->is_active);
        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status);
    }

    public function test_rute_yang_hanya_menerima_post_menolak_get(): void
    {
        $this->get('/checkout')->assertStatus(405);
        $this->get('/pesanan/bukti')->assertStatus(405);
        $this->get('/admin/logout')->assertStatus(405);
        $this->get('/admin/menu/1/status')->assertStatus(405);
        $this->post('/pesanan/berhasil')->assertStatus(405);
    }

    // ---------- Data pelanggan ----------

    public function test_kode_di_sesi_hanya_mengisi_kolom_dan_tidak_membuka_rincian(): void
    {
        Pesanan::factory()->create([
            'kode_pesanan' => 'CTR-0001',
            'nama_pemesan' => 'Putri Najwa',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Rahasia No. 99',
        ]);

        $this->withSession(['pesanan_terakhir' => 'CTR-0001'])
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('value="CTR-0001"', false)
            ->assertDontSee('Putri Najwa')
            ->assertDontSee('Jl. Rahasia No. 99');

        // Parameter di URL tidak memverifikasi apa pun.
        $this->get('/pesanan/cek?kode_pesanan=CTR-0001&empat_digit_hp=7890')
            ->assertOk()
            ->assertDontSee('Putri Najwa')
            ->assertSessionMissing('pesanan_dicek');
    }

    public function test_checkout_mengabaikan_field_tambahan_yang_diselipkan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $menu = Menu::factory()->create(['harga' => 32000, 'kalori' => 380]);

        $this->withSession(['keranjang' => [$menu->id => 2]])
            ->post(route('checkout.store'), [
                'nama_pemesan' => 'Putri Najwa',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Contoh No. 12, Pekanbaru',
                'tanggal_antar' => '2026-12-11',
                // Field yang tidak boleh bisa diatur dari form:
                'id' => 777,
                'kode_pesanan' => 'CTR-9999',
                'status' => Pesanan::SELESAI,
                'total_harga' => 1,
                'total_kalori' => 1,
                'bukti_bayar' => 'bukti-bayar/palsu.jpg',
            ])
            ->assertRedirect(route('pesanan.berhasil'))
            ->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();

        $this->assertNotSame(777, $pesanan->id);
        $this->assertNotSame('CTR-9999', $pesanan->kode_pesanan);
        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->status);
        $this->assertSame(64000, $pesanan->total_harga);
        $this->assertSame(760, $pesanan->total_kalori);
        $this->assertNull($pesanan->bukti_bayar);
    }

    public function test_bukti_bayar_tidak_bisa_diakses_lewat_url_publik(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $path = UploadedFile::fake()->image('transfer.jpg', 300, 300)->store('bukti-bayar', 'local');

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        // Tergantung lingkungan, Laravel menjawab 403 atau 404. Yang penting bukan isi berkasnya.
        $status = $this->get("/storage/{$path}")->getStatusCode();

        $this->assertContains($status, [403, 404], "URL publik /storage/{$path} seharusnya tidak menyajikan bukti bayar (status {$status}).");
    }

    // ---------- Token CSRF ----------

    public function test_setiap_form_non_get_memuat_token_csrf(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Rendah kalori', 'slug' => 'rendah-kalori']);
        $kosong = Kategori::factory()->create(['nama' => 'Kategori Kosong', 'slug' => 'kategori-kosong']);
        $menu = Menu::factory()->for($kategori, 'kategori')->unggulan()->create(['kalori' => 450]);
        $menuLain = Menu::factory()->for($kategori, 'kategori')->create(['kalori' => 400]);
        $pesanan = Pesanan::factory()->create();
        DetailPesanan::factory()->for($pesanan, 'pesanan')->for($menu, 'menu')->create();
        $admin = User::factory()->create();

        $total = 0;

        $periksa = function (string $label, string $url) use (&$total): void {
            $respons = $this->get($url);
            $respons->assertOk();

            $total += $this->hitungFormBertoken($respons->getContent(), $label);
        };

        // Halaman pelanggan.
        $this->withSession([
            'keranjang' => [$menu->id => 2, $menuLain->id => 1],
            'kalkulator' => [
                'jenis_kelamin' => 'perempuan', 'usia' => '21', 'berat' => '55',
                'tinggi' => '160', 'aktivitas' => 'ringan', 'tujuan' => 'jaga',
            ],
            'pesanan_dicek' => $pesanan->kode_pesanan,
        ]);

        $periksa('katalog menu', route('menu.index'));
        $periksa('detail menu', route('menu.show', $menu));
        $periksa('kalkulator', route('kalkulator.index'));
        $periksa('keranjang dan checkout', route('keranjang.index'));
        $periksa('cek pesanan', route('pesanan.cek'));

        // Login admin (sebagai tamu), lalu halaman admin.
        $periksa('login admin', route('admin.login'));

        $this->actingAs($admin);

        $periksa('dashboard admin', route('admin.dashboard'));
        $periksa('daftar kategori', route('admin.kategori.index'));
        $periksa('ubah kategori', route('admin.kategori.edit', $kosong));
        $periksa('daftar menu admin', route('admin.menu.index'));
        $periksa('tambah menu', route('admin.menu.create'));
        $periksa('ubah menu', route('admin.menu.edit', $menu));
        $periksa('daftar pesanan admin', route('admin.pesanan.index'));
        $periksa('detail pesanan admin', route('admin.pesanan.show', $pesanan));

        // Pastikan sapuan ini tidak kosong: halaman-halaman di atas memuat puluhan form.
        $this->assertGreaterThanOrEqual(20, $total, "Hanya {$total} form yang diperiksa; sapuan CSRF seharusnya mencakup lebih banyak.");
    }

    private function hitungFormBertoken(string $html, string $label): int
    {
        $dom = new DOMDocument();
        $sebelumnya = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        $xpath = new DOMXPath($dom);
        $jumlah = 0;

        foreach ($xpath->query('//form') as $form) {
            $metode = strtoupper($form->getAttribute('method') ?: 'GET');

            if ($metode === 'GET') {
                continue;
            }

            $jumlah++;

            $this->assertGreaterThan(
                0,
                $xpath->query('.//input[@name="_token"]', $form)->length,
                "Form ke {$form->getAttribute('action')} pada halaman {$label} tidak memuat token CSRF."
            );
        }

        return $jumlah;
    }

    // ---------- Escape keluaran (XSS) ----------

    public function test_input_berbahaya_tidak_pernah_tampil_mentah(): void
    {
        // Hari ini 10 Desember 2026; rekap dashboard bawaan adalah 11 Desember.
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $p = self::PAYLOAD;

        $kategori = Kategori::factory()->create(['nama' => $p, 'slug' => 'xss']);
        $menu = Menu::factory()->for($kategori, 'kategori')->unggulan()
            ->create(['nama' => $p, 'deskripsi' => $p, 'kalori' => 450]);
        $pesanan = Pesanan::factory()->status(Pesanan::DIPROSES)->create([
            'nama_pemesan' => $p,
            'alamat' => $p . ' Jl. Contoh No. 12',
            'tanggal_antar' => '2026-12-11',
        ]);
        DetailPesanan::factory()->for($pesanan, 'pesanan')->for($menu, 'menu')->create(['jumlah' => 1]);
        $admin = User::factory()->create();

        $this->withSession([
            'keranjang' => [$menu->id => 1],
            'kalkulator' => [
                'jenis_kelamin' => 'perempuan', 'usia' => '21', 'berat' => '55',
                'tinggi' => '160', 'aktivitas' => 'ringan', 'tujuan' => 'jaga',
            ],
            'pesanan_terakhir' => $pesanan->kode_pesanan,
            'pesanan_dicek' => $pesanan->kode_pesanan,
        ]);

        $halaman = [
            'beranda' => route('beranda'),
            'katalog menu' => route('menu.index'),
            'detail menu' => route('menu.show', $menu),
            'kalkulator (rekomendasi)' => route('kalkulator.index'),
            'keranjang' => route('keranjang.index'),
            'pesanan berhasil' => route('pesanan.berhasil'),
            'cek pesanan' => route('pesanan.cek'),
        ];

        $halamanAdmin = [
            'dashboard (rekap)' => route('admin.dashboard'),
            'daftar kategori' => route('admin.kategori.index'),
            'daftar menu admin' => route('admin.menu.index'),
            'ubah menu' => route('admin.menu.edit', $menu),
            'daftar pesanan admin' => route('admin.pesanan.index'),
            'detail pesanan admin' => route('admin.pesanan.show', $pesanan),
        ];

        $periksa = function (string $label, string $url) use ($p): void {
            $isi = $this->get($url)->assertOk()->getContent();

            $this->assertStringNotContainsString($p, $isi, "Halaman {$label} menampilkan input berbahaya tanpa escape.");
            $this->assertStringContainsString(e($p), $isi, "Halaman {$label} seharusnya menampilkan teks itu dalam bentuk ter-escape.");
        };

        foreach ($halaman as $label => $url) {
            $periksa($label, $url);
        }

        $this->actingAs($admin);

        foreach ($halamanAdmin as $label => $url) {
            $periksa($label, $url);
        }
    }
}