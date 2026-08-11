<?php

namespace Database\Factories\Master;

use App\Models\Master\BankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
{
    protected $model = BankAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_name' => fake()->randomElement(['Bank BPD Sulsel', 'Bank Mandiri', 'Bank BRI']),
            'account_number' => fake()->numerify('##########'),
            'account_holder' => fake()->company(),
            'branch' => 'Makassar',
            'is_default' => false,
            'is_active' => true,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default' => true,
        ]);
    }
}
