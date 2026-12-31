<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');

        $this->admin = User::factory()->create([
            'name' => 'Admin Uji',
            'email' => 'admin.uji@sehatku.test',
            'password' => 'rahasia123',
        ]);
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('SehatKu Admin')
            ->assertSee('Masuk untuk mengelola menu dan pesanan.')
            ->assertSee('Kembali ke halaman menu');
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_permintaan_json_tanpa_login_ditolak(): void
    {
        $this->getJson('/admin')->assertUnauthorized();
    }

    public function test_login_berhasil(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'admin.uji@sehatku.test',
            'password' => 'rahasia123',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_email_dinormalisasi_huruf_kecil_dan_spasi(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => '  ADMIN.UJI@sehatku.test ',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'admin.uji@sehatku.test',
            'password' => 'salah-total',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_email_tidak_terdaftar_menghasilkan_pesan_yang_sama(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'tidak.ada@sehatku.test',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    /** @return array<string, array{0: array<string, string>, 1: string}> */
    public static function inputTidakValid(): array
    {
        return [
            'email kosong' => [['email' => '', 'password' => 'rahasia123'], 'email'],
            'email bukan alamat email' => [['email' => 'bukan-email', 'password' => 'rahasia123'], 'email'],
            'kata sandi kosong' => [['email' => 'admin.uji@sehatku.test', 'password' => ''], 'password'],
        ];
    }

    #[DataProvider('inputTidakValid')]
    public function test_input_tidak_valid_ditolak(array $data, string $kolom): void
    {
        $this->post(route('admin.login.store'), $data)->assertSessionHasErrors($kolom);

        $this->assertGuest();
    }

    public function test_percobaan_login_dibatasi_walau_kata_sandi_akhirnya_benar(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), [
                'email' => 'admin.uji@sehatku.test',
                'password' => 'salah-total',
            ]);
        }

        $this->post(route('admin.login.store'), [
            'email' => 'admin.uji@sehatku.test',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_yang_sudah_login_dialihkan_dari_halaman_login(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_dashboard_menyapa_admin(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Selamat datang, Admin Uji.');
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('sukses', 'Anda telah keluar.');

        $this->assertGuest();
    }

    public function test_logout_butuh_login(): void
    {
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    }

    public function test_kata_sandi_disimpan_dalam_bentuk_hash(): void
    {
        $this->assertNotSame('rahasia123', $this->admin->password);
        $this->assertTrue(Hash::check('rahasia123', $this->admin->password));
    }

    public function test_akun_dari_seeder_memiliki_kata_sandi_ter_hash(): void
    {
        $this->seed(UserSeeder::class);

        $akun = User::where('email', 'admin@sehatku.test')->firstOrFail();

        $this->assertNotSame('password', $akun->password);
        $this->assertTrue(Hash::check('password', $akun->password));
    }

    public function test_semua_rute_admin_selain_login_dilindungi_middleware_auth(): void
    {
        $rute = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'admin'))
            ->reject(fn ($r) => in_array($r->getName(), ['admin.login', 'admin.login.store'], true));

        $this->assertNotEmpty($rute);

        foreach ($rute as $r) {
            $this->assertContains(
                'auth',
                $r->gatherMiddleware(),
                "Rute {$r->uri()} ({$r->getName()}) tidak dilindungi middleware auth."
            );
        }
    }
}