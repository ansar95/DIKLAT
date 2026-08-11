<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\ApplicantActivity;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Support\Enums\ApplicantActivityType;
use App\Support\Enums\Gender;
use Illuminate\Database\Seeder;

class ApplicantSeeder extends Seeder
{
    public function run(): void
    {
        $campus = Campus::query()->where('is_active', true)->first();
        $level = EducationLevel::query()->where('code', 'S1')->first()
            ?? EducationLevel::query()->where('is_active', true)->first();
        $program = $campus
            ? StudyProgram::query()->where('campus_id', $campus->id)->where('is_active', true)->first()
            : null;
        $major = $program
            ? Major::query()->where('study_program_id', $program->id)->where('is_active', true)->first()
            : null;

        if (! $campus || ! $level || ! $program || ! $major) {
            return;
        }

        $samples = [
            [
                'full_name' => 'Andi Pratama Putra',
                'email' => 'andi.pratama@example.com',
                'phone' => '081234567890',
                'gender' => Gender::Male,
            ],
            [
                'full_name' => 'Siti Rahmawati',
                'email' => 'siti.rahma@example.com',
                'phone' => '081298765432',
                'gender' => Gender::Female,
            ],
            [
                'full_name' => 'Budi Santoso',
                'email' => 'budi.santoso@example.com',
                'phone' => '082211223344',
                'gender' => Gender::Male,
            ],
        ];

        foreach ($samples as $sample) {
            $applicant = Applicant::query()->updateOrCreate(
                ['email' => $sample['email']],
                [
                    'full_name' => $sample['full_name'],
                    'birth_place' => 'Makassar',
                    'birth_date' => '2000-05-15',
                    'gender' => $sample['gender'],
                    'domicile_address' => 'Jl. Perintis Kemerdekaan No. 10, Makassar',
                    'identity_address' => 'Jl. Veteran Selatan No. 5, Makassar',
                    'campus_id' => $campus->id,
                    'education_level_id' => $level->id,
                    'study_program_id' => $program->id,
                    'major_id' => $major->id,
                    'phone' => $sample['phone'],
                    'is_active' => true,
                    'internal_notes' => 'Data contoh untuk pengujian modul Pemohon.',
                ],
            );

            ApplicantActivity::query()->firstOrCreate(
                [
                    'applicant_id' => $applicant->id,
                    'type' => ApplicantActivityType::Created,
                ],
                [
                    'title' => ApplicantActivityType::Created->label(),
                    'description' => 'Pemohon contoh ditambahkan melalui seeder.',
                    'occurred_at' => now(),
                ],
            );
        }
    }
}
