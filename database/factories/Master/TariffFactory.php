<?php

namespace Database\Factories\Master;

use App\Models\Master\Service;
use App\Models\Master\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tariff>
 */
class TariffFactory extends Factory
{
    protected $model = Tariff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'amount' => fake()->randomFloat(2, 100000, 2000000),
            'effective_date' => fake()->date(),
            'is_active' => true,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
