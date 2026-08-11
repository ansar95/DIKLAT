<?php

namespace Database\Factories\Master;

use App\Models\Master\LetterTemplate;
use App\Models\Master\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterTemplate>
 */
class LetterTemplateFactory extends Factory
{
    protected $model = LetterTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'name' => fake()->words(3, true),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'version' => '1.0',
            'is_active' => true,
        ];
    }
}
