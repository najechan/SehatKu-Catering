<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');

        $this->admin = User::factory()->create(['name' => 'Putri Najwa']);
    }

    public function test_sidebar_menampilkan_judul_nama_admin_dan_tombol_keluar(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('SehatKu Admin')
            ->assertSee('Dashboard')
            ->assertSee('Masuk sebagai')
            ->assertSee('Putri Najwa')
            ->assertSee('Keluar')
            ->assertSee('action="' . route('admin.logout') . '"', false);
    }

    public function test_tautan_halaman_aktif_ditandai(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);
    }

    public function test_tombol_hamburger_untuk_ponsel_tersedia(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-nav-toggle', false)
            ->assertSee('aria-controls="sidebar-admin"', false)
            ->assertSee('id="sidebar-admin"', false);
    }

    public function test_judul_halaman_memuat_nama_aplikasi(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · Admin - ' . e(config('app.name')) . '</title>', false);
    }

    public function test_nama_admin_di_sidebar_di_escape(): void
    {
        $this->admin->update(['name' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_layout_guest_dan_admin_memakai_satu_layout_dasar_dan_komponen_yang_sama(): void
    {
        foreach (['guest', 'admin'] as $nama) {
            $isi = file_get_contents(resource_path("views/components/layouts/{$nama}.blade.php"));

            $this->assertStringContainsString(
                '<x-layouts.base',
                $isi,
                "Layout {$nama} harus memakai layouts.base (NF-02)."
            );
            $this->assertStringContainsString(
                '<x-flash',
                $isi,
                "Layout {$nama} harus memakai komponen flash yang sama (NF-02)."
            );
        }
    }
}