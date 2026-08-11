<?php

namespace Database\Factories\Master;

use App\Models\Master\Campus;
use App\Models\Master\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyProgram>
 */
class StudyProgramFactory extends Factory
{
    protected $model = StudyProgram::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campus_id' => Campus::factory(),
            'name' => fake()->randomElement(['Kedokteran', 'Keperawatan', 'Kesehatan Masyarakat', 'Farmasi']),
            'code' => strtoupper(fake()->optional()->lexify('PRO_???')),
            'is_active' => true,
        ];
    }
}
