<?php

namespace Database\Factories;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    protected $model = Barang::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->words(3, true),
            'kategori_id' => Kategori::factory(),
            'stok' => fake()->numberBetween(0, 50),
            'harga' => fake()->numberBetween(1000, 5000000),
            'deskripsi' => fake()->sentence(),
        ];
    }
}
