<?php

namespace Database\Factories;

use App\Models\KlasifikasiArsip;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
use App\Models\TemplateSurat;
use Illuminate\Database\Eloquent\Factories\Factory;

class SuratKeluarFactory extends Factory
{
    protected $model = SuratKeluar::class;

    public function definition(): array
    {
        $status = StatusSurat::inRandomOrder()->first() ?? StatusSurat::factory()->create();
        $template = TemplateSurat::inRandomOrder()->first() ?? TemplateSurat::factory()->create();
        $klasifikasi = KlasifikasiArsip::inRandomOrder()->first() ?? KlasifikasiArsip::factory()->create();

        return [
            'nomor_surat' => 'SK/'.$this->faker->unique()->numberBetween(1000, 9999),
            'tanggal_surat' => $this->faker->date(),
            'tujuan' => $this->faker->company(),
            'is_internal' => $this->faker->boolean(),
            'tujuan_user_id' => null,
            'perihal' => $this->faker->sentence(),
            'sifat' => $this->faker->randomElement(['Biasa', 'Segera', 'Sangat Segera', 'Rahasia']),
            'status' => $this->faker->randomElement(['Draft', 'Review', 'Signed', 'Sent', 'Archived']),
            'isi_surat' => $this->faker->paragraph(),
            'tembusan' => null,
            'file_path' => null,
            'penandatangan_id' => null,
            'qr_code' => null,
            'signature_hash' => null,
            'signed_at' => null,
            'template_id' => $template->id,
            'klasifikasi_arsip_id' => $klasifikasi->id,
            'status_surat_id' => $status->id,
            'tampilkan_header' => true,
        ];
    }
}
