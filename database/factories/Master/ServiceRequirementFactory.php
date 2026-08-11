<?php

namespace Database\Factories\Master;

use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequirement>
 */
class ServiceRequirementFactory extends Factory
{
    protected $model = ServiceRequirement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'name' => fake()->words(2, true),
            'code' => strtoupper(fake()->unique()->lexify('DOC_???')),
            'is_required' => fake()->boolean(80),
            'allowed_mimes' => 'pdf,jpg,jpeg,png,doc,docx',
            'max_size_kb' => 5120,
            'notes' => fake()->optional()->sentence(),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function required(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => true,
        ]);
    }

    public function optional(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => false,
        ]);
    }
}
