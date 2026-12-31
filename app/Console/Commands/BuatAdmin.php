<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'sehatku:admin {email : Email akun admin} {--nama=Admin SehatKu : Nama tampilan (hanya untuk akun baru)}';

    protected $description = 'Membuat akun admin baru, atau mengatur ulang kata sandi akun yang sudah ada';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $sandi = (string) $this->secret('Kata sandi (minimal 8 karakter)');
        $ulang = (string) $this->secret('Ulangi kata sandi');

        if (mb_strlen($sandi) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        if (! hash_equals($sandi, $ulang)) {
            $this->error('Kata sandi dan pengulangannya tidak sama.');

            return self::FAILURE;
        }

        $pengguna = User::where('email', $email)->first();

        if ($pengguna !== null) {
            $pengguna->update(['password' => $sandi]);
            $this->info("Kata sandi akun {$email} berhasil diganti.");

            return self::SUCCESS;
        }

        User::create([
            'name' => (string) $this->option('nama'),
            'email' => $email,
            'password' => $sandi,
        ]);

        $this->info("Akun admin {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}