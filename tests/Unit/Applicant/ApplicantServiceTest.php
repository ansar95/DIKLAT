<?php

namespace Tests\Unit\Applicant;

use App\DTOs\Applicant\ApplicantData;
use App\Models\Applicant;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Services\Applicant\ApplicantService;
use App\Support\Enums\Gender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_applicant_and_audit_trail(): void
    {
        $campus = Campus::factory()->create();
        $level = EducationLevel::factory()->create();
        $program = StudyProgram::factory()->create(['campus_id' => $campus->id]);
        $major = Major::factory()->create(['study_program_id' => $program->id]);

        $applicant = app(ApplicantService::class)->createFromDto(ApplicantData::fromArray([
            'full_name' => 'Tes Pemohon',
            'birth_place' => 'Makassar',
            'birth_date' => '1999-08-17',
            'gender' => Gender::Male->value,
            'domicile_address' => 'Jl. Domisili',
            'identity_address' => 'Jl. KTP',
            'campus_id' => $campus->id,
            'education_level_id' => $level->id,
            'study_program_id' => $program->id,
            'major_id' => $major->id,
            'email' => 'tes.pemohon@example.com',
            'phone' => '081355667788',
            'is_active' => true,
        ]));

        $this->assertInstanceOf(Applicant::class, $applicant);
        $this->assertDatabaseHas('applicant_activities', [
            'applicant_id' => $applicant->id,
            'type' => 'created',
        ]);
    }

    public function test_it_soft_deletes_applicant(): void
    {
        $applicant = Applicant::factory()->create();

        app(ApplicantService::class)->delete($applicant->id);

        $this->assertSoftDeleted('applicants', ['id' => $applicant->id]);
    }
}
