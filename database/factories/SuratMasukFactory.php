<?php

namespace Database\Factories;

use App\Models\KlasifikasiArsip;
use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use Illuminate\Database\Eloquent\Factories\Factory;

class SuratMasukFactory extends Factory
{
    protected $model = SuratMasuk::class;

    public function definition(): array
    {
        $status = StatusSurat::inRandomOrder()->first() ?? StatusSurat::factory()->create();
        $klasifikasi = KlasifikasiArsip::inRandomOrder()->first() ?? KlasifikasiArsip::factory()->create();

        return [
            'nomor_surat' => 'SM/'.$this->faker->unique()->numberBetween(1000, 9999),
            'nomor_agenda' => 'AG/'.$this->faker->unique()->numberBetween(1000, 9999),
            'tanggal_surat' => $this->faker->date(),
            'tanggal_diterima' => $this->faker->date(),
            'pengirim' => $this->faker->company(),
            'perihal' => $this->faker->sentence(),
            'sifat' => $this->faker->randomElement(['Biasa', 'Segera', 'Sangat Segera', 'Rahasia']),
            'status' => $this->faker->randomElement(['Pending', 'Didisposisi', 'Diproses', 'Selesai']),
            'isi_ringkas' => $this->faker->paragraph(),
            'file_path' => null,
            'klasifikasi_arsip_id' => $klasifikasi->id,
            'status_surat_id' => $status->id,
        ];
    }
}
