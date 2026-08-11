<?php

namespace Database\Factories;

use App\Models\Applicant;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Support\Enums\Gender;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Applicant>
 */
class ApplicantFactory extends Factory
{
    protected $model = Applicant::class;

    public function definition(): array
    {
        $campus = Campus::query()->inRandomOrder()->first() ?? Campus::factory()->create();
        $level = EducationLevel::query()->inRandomOrder()->first() ?? EducationLevel::factory()->create();
        $program = StudyProgram::query()->where('campus_id', $campus->id)->inRandomOrder()->first()
            ?? StudyProgram::factory()->create(['campus_id' => $campus->id]);
        $major = Major::query()->where('study_program_id', $program->id)->inRandomOrder()->first()
            ?? Major::factory()->create(['study_program_id' => $program->id]);

        return [
            'full_name' => fake()->name(),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-35 years', '-18 years')->format('Y-m-d'),
            'gender' => fake()->randomElement([Gender::Male, Gender::Female]),
            'domicile_address' => fake()->address(),
            'identity_address' => fake()->address(),
            'campus_id' => $campus->id,
            'education_level_id' => $level->id,
            'study_program_id' => $program->id,
            'major_id' => $major->id,
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->unique()->numerify('##########'),
            'photo_path' => null,
            'is_active' => true,
            'internal_notes' => fake()->optional()->sentence(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
