<?php

namespace Database\Factories\Master;

use App\Models\Master\ResearchType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResearchType>
 */
class ResearchTypeFactory extends Factory
{
    protected $model = ResearchType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('RES_???'));

        return [
            'name' => fake()->words(2, true),
            'code' => $code,
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
