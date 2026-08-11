<?php

namespace Database\Factories\Master;

use App\Models\Master\Service;
use App\Models\Master\Tariff;
use App\Models\Master\TariffHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TariffHistory>
 */
class TariffHistoryFactory extends Factory
{
    protected $model = TariffHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $newAmount = fake()->randomFloat(2, 100000, 2000000);

        return [
            'tariff_id' => Tariff::factory(),
            'service_id' => Service::factory(),
            'previous_amount' => null,
            'new_amount' => $newAmount,
            'previous_effective_date' => null,
            'new_effective_date' => fake()->date(),
            'changed_at' => now(),
            'notes' => 'Tarif awal',
        ];
    }
}
