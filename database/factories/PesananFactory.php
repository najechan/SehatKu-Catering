<?php

namespace Database\Factories;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pesanan> */
class PesananFactory extends Factory
{
    protected $model = Pesanan::class;

    public function definition(): array
    {
        return [
            'kode_pesanan' => sprintf('CTR-%04d', fake()->unique()->numberBetween(1, 9999)),
            'nama_pemesan' => fake()->name(),
            'no_hp' => '081' . fake()->numerify('#########'),
            'alamat' => fake()->streetAddress() . ', Pekanbaru',
            'tanggal_antar' => now()->addDays(2)->toDateString(),
            'total_harga' => 64000,
            'total_kalori' => 760,
            'status' => Pesanan::MENUNGGU_PEMBAYARAN,
            'bukti_bayar' => null,
        ];
    }

    public function status(string $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function denganBukti(string $path = 'bukti-bayar/contoh.jpg'): static
    {
        return $this->state(['bukti_bayar' => $path]);
    }
}