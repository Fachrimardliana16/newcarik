<?php

namespace Database\Factories;

use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\SuratKeluar;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Disposisi>
 */
class DisposisiFactory extends Factory
{
    protected $model = Disposisi::class;

    public function definition(): array
    {
        return [
            'surat_masuk_id' => SuratMasuk::factory(),
            'surat_keluar_id' => null,
            'dari_user_id' => User::factory(),
            'kepada_user_id' => User::factory(),
            'instruksi' => $this->faker->paragraph(),
            'prioritas' => 'Biasa',
            'status' => 'Pending',
            'batas_waktu' => null,
            'dibaca_pada' => null,
            'selesai_pada' => null,
            'catatan_penyelesaian' => null,
            'catatan_pengembalian' => null,
            'dikembalikan_pada' => null,
        ];
    }

    public function forSuratKeluar(): static
    {
        return $this->state(fn (array $attributes) => [
            'surat_masuk_id' => null,
            'surat_keluar_id' => SuratKeluar::factory(),
        ]);
    }
}
