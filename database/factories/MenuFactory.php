<?php

namespace Database\Factories;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Menu> */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    public function definition(): array
    {
        $protein = fake()->numberBetween(5, 40);
        $karbohidrat = fake()->numberBetween(10, 60);
        $lemak = fake()->numberBetween(3, 20);

        return [
            'kategori_id' => Kategori::factory(),
            'nama' => fake()->unique()->words(3, true),
            'deskripsi' => fake()->sentence(),
            'harga' => fake()->numberBetween(15, 40) * 1000,
            'kalori' => (int) round($protein * 4 + $karbohidrat * 4 + $lemak * 9),
            'protein' => $protein,
            'karbohidrat' => $karbohidrat,
            'lemak' => $lemak,
            'foto_utama' => null,
            'is_active' => true,
            'is_unggulan' => false,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function unggulan(): static
    {
        return $this->state(['is_unggulan' => true]);
    }
}