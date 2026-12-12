<?php

namespace Database\Factories;

use App\Models\ArsipDigital;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArsipDigital>
 */
class ArsipDigitalFactory extends Factory
{
    protected $model = ArsipDigital::class;

    public function definition(): array
    {
        $tanggal = $this->faker->dateTimeBetween('-2 years', 'now');

        return [
            'judul' => $this->faker->sentence(4),
            'nomor_arsip' => 'ARS-'.$this->faker->unique()->numerify('####'),
            'kategori' => $this->faker->randomElement(['Dokumen', 'Gambar', 'Sertifikat', 'Laporan']),
            'file_path' => null,
            'deskripsi' => $this->faker->sentence(),
            'tanggal_arsip' => $tanggal,
            'uploaded_by' => User::factory(),
        ];
    }
}
