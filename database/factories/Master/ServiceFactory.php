<?php

namespace Database\Factories\Master;

use App\Models\Master\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('???'));

        return [
            'name' => fake()->words(2, true),
            'code' => $code,
            'description' => fake()->optional()->sentence(),
            'sla_days' => fake()->numberBetween(3, 14),
            'is_active' => true,
            'icon' => 'heroicon-o-document-text',
            'badge_color' => fake()->randomElement(['#6E0323', '#14B8B1', '#16A34A']),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
