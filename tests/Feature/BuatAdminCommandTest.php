<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BuatAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_akun_admin_baru_dengan_kata_sandi_ter_hash(): void
    {
        $this->artisan('sehatku:admin', ['email' => 'Baru@Sehatku.test', '--nama' => 'Putri Najwa'])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->expectsOutputToContain('berhasil dibuat')
            ->assertSuccessful();

        $akun = User::where('email', 'baru@sehatku.test')->firstOrFail();

        $this->assertSame('Putri Najwa', $akun->name);
        $this->assertNotSame('rahasia123', $akun->password);
        $this->assertTrue(Hash::check('rahasia123', $akun->password));
    }

    public function test_mengatur_ulang_kata_sandi_akun_yang_sudah_ada(): void
    {
        $akun = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'ada@sehatku.test',
            'password' => 'sandi-lama-1',
        ]);

        $this->artisan('sehatku:admin', ['email' => 'ada@sehatku.test'])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'sandi-baru-2')
            ->expectsQuestion('Ulangi kata sandi', 'sandi-baru-2')
            ->expectsOutputToContain('berhasil diganti')
            ->assertSuccessful();

        $akun->refresh();

        $this->assertSame('Nama Lama', $akun->name);
        $this->assertTrue(Hash::check('sandi-baru-2', $akun->password));
        $this->assertSame(1, User::count());
    }

    public function test_kata_sandi_yang_tidak_sama_ditolak(): void
    {
        $this->artisan('sehatku:admin', ['email' => 'baru@sehatku.test'])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia124')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_kata_sandi_terlalu_pendek_ditolak(): void
    {
        $this->artisan('sehatku:admin', ['email' => 'baru@sehatku.test'])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'pendek')
            ->expectsQuestion('Ulangi kata sandi', 'pendek')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_email_tidak_valid_ditolak_tanpa_bertanya(): void
    {
        $this->artisan('sehatku:admin', ['email' => 'bukan-email'])
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}