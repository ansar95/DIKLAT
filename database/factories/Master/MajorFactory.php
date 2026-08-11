<?php

namespace Database\Factories\Master;

use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Major>
 */
class MajorFactory extends Factory
{
    protected $model = Major::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_program_id' => StudyProgram::factory(),
            'name' => fake()->words(2, true),
            'code' => strtoupper(fake()->optional()->lexify('MAJ_???')),
            'is_active' => true,
        ];
    }
}
