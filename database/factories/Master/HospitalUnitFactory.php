<?php

namespace Database\Factories\Master;

use App\Models\Master\HospitalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HospitalUnit>
 */
class HospitalUnitFactory extends Factory
{
    protected $model = HospitalUnit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('UNIT_???'));

        return [
            'name' => fake()->words(2, true),
            'code' => $code,
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }
}
