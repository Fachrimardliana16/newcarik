<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'code' => Str::upper(Str::random(8)),
            'type' => Unit::TYPE_SUB_DEPARTEMENT,
            'parent_id' => null,
            'level' => Unit::LEVEL_SUB_DEPARTEMENT,
        ];
    }

    /**
     * A sub-department under a fresh department, so a test that needs a real
     * escalation chain does not have to build the tree by hand.
     */
    public function subDepartment(): static
    {
        return $this->state(function (array $attributes) {
            $department = Unit::factory()->department()->create();

            return [
                'type' => Unit::TYPE_SUB_DEPARTEMENT,
                'level' => Unit::LEVEL_SUB_DEPARTEMENT,
                'parent_id' => $department->id,
            ];
        });
    }

    public function department(): static
    {
        return $this->state(function (array $attributes) {
            $direksi = Unit::factory()->direksi()->create();

            return [
                'type' => Unit::TYPE_DEPARTEMENT,
                'level' => Unit::LEVEL_DEPARTEMENT,
                'parent_id' => $direksi->id,
            ];
        });
    }

    public function direksi(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Unit::TYPE_DIREKSI,
            'level' => Unit::LEVEL_DIREKSI,
            'parent_id' => null,
        ]);
    }

    /**
     * A branch: peer-rank with a sub-department, but parented by the directorate.
     */
    public function branch(): static
    {
        return $this->state(function (array $attributes) {
            $direksi = Unit::factory()->direksi()->create();

            return [
                'type' => Unit::TYPE_UNIT_CABANG,
                'level' => Unit::LEVEL_UNIT_CABANG,
                'parent_id' => $direksi->id,
            ];
        });
    }
}