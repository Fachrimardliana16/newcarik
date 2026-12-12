<?php

namespace Database\Factories;

use App\Models\KlasifikasiArsip;
use Illuminate\Database\Eloquent\Factories\Factory;

class KlasifikasiArsipFactory extends Factory
{
    protected $model = KlasifikasiArsip::class;

    public function definition(): array
    {
        return [
            'kode' => $this->faker->unique()->regexify('[0-9]{2}\.[0-9]{2}'),
            'nama' => $this->faker->unique()->word(),
            'keterangan' => $this->faker->sentence(),
            'parent_id' => null,
            'level' => 1,
        ];
    }
}
