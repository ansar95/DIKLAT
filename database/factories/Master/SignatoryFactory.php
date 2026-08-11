<?php

namespace Database\Factories\Master;

use App\Models\Master\Signatory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Signatory>
 */
class SignatoryFactory extends Factory
{
    protected $model = Signatory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nip' => fake()->numerify('19######### ########'),
            'position' => fake()->randomElement(['Direktur', 'Kepala Bidang DIKLAT', 'Kepala Bagian']),
            'signature_path' => null,
            'is_active' => true,
            'valid_from' => now()->startOfYear()->toDateString(),
            'valid_until' => now()->endOfYear()->toDateString(),
        ];
    }
}
