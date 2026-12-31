<?php

namespace Database\Factories;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DetailPesanan> */
class DetailPesananFactory extends Factory
{
    protected $model = DetailPesanan::class;

    public function definition(): array
    {
        return [
            'pesanan_id' => Pesanan::factory(),
            'menu_id' => Menu::factory(),
            'jumlah' => 1,
            'harga_satuan' => 32000,
            'kalori_satuan' => 380,
            'subtotal' => 32000,
        ];
    }
}