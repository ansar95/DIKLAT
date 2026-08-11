<?php

namespace Database\Factories\Master;

use App\Models\Master\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campus>
 */
class CampusFactory extends Factory
{
    protected $model = Campus::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' '.fake()->randomElement(['Universitas', 'Institut', 'Politeknik']),
            'abbreviation' => strtoupper(fake()->unique()->lexify('???')),
            'city' => 'Makassar',
            'is_active' => true,
        ];
    }
}
