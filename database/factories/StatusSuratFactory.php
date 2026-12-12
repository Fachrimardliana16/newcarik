<?php

namespace Database\Factories;

use App\Models\StatusSurat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusSurat>
 */
class StatusSuratFactory extends Factory
{
    protected $model = StatusSurat::class;

    public function definition(): array
    {
        $nama = $this->faker->unique()->randomElement([
            'Draft', 'Diterima', 'Menunggu Verifikasi', 'Didisposisi', 'Diproses', 'Selesai',
        ]);

        return [
            'nama' => $nama,
            'urutan' => $this->faker->numberBetween(1, 10),
            'warna' => '#'. $this->faker->hexColor(),
            'is_default' => false,
        ];
    }
}
