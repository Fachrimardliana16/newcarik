<?php

namespace Database\Factories;

use App\Models\TemplateSurat;
use Illuminate\Database\Eloquent\Factories\Factory;

class TemplateSuratFactory extends Factory
{
    protected $model = TemplateSurat::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word().' Template',
            'content' => $this->faker->paragraphs(3, true),
            'description' => $this->faker->sentence(),
            'kop_surat' => null,
            'logo_surat' => null,
        ];
    }
}
