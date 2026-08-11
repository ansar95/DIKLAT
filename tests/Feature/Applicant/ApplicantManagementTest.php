<?php

namespace Tests\Feature\Applicant;

use App\Livewire\Applicants\Form;
use App\Livewire\Applicants\Index;
use App\Livewire\Applicants\Show;
use App\Models\Applicant;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Support\Enums\Gender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicantManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{campus: Campus, level: EducationLevel, program: StudyProgram, major: Major}
     */
    protected function seedRelations(): array
    {
        $campus = Campus::factory()->create();
        $level = EducationLevel::factory()->create();
        $program = StudyProgram::factory()->create(['campus_id' => $campus->id]);
        $major = Major::factory()->create(['study_program_id' => $program->id]);

        return compact('campus', 'level', 'program', 'major');
    }

    public function test_applicant_index_page_renders(): void
    {
        $this->seedRelations();
        Applicant::factory()->create(['full_name' => 'Andi Pratama']);

        $this->get(route('applicants.index'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Andi Pratama');
    }

    public function test_applicant_can_be_created_through_wizard(): void
    {
        ['campus' => $campus, 'level' => $level, 'program' => $program, 'major' => $major] = $this->seedRelations();

        Livewire::test(Form::class)
            ->set([
                'full_name' => 'Siti Rahma',
                'birth_place' => 'Makassar',
                'birth_date' => '2001-01-10',
                'gender' => Gender::Female->value,
                'campus_id' => $campus->id,
                'education_level_id' => $level->id,
                'study_program_id' => $program->id,
                'major_id' => $major->id,
                'email' => 'siti.rahma@example.com',
                'phone' => '081234567890',
                'domicile_address' => 'Jl. Domisili 1',
                'identity_address' => 'Jl. KTP 1',
                'is_active' => true,
                'step' => 4,
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('applicants', [
            'email' => 'siti.rahma@example.com',
            'full_name' => 'Siti Rahma',
        ]);

        $this->assertDatabaseHas('applicant_activities', [
            'type' => 'created',
        ]);
    }

    public function test_applicant_detail_page_renders(): void
    {
        $this->seedRelations();
        $applicant = Applicant::factory()->create(['full_name' => 'Budi Santoso']);

        $this->get(route('applicants.show', $applicant))
            ->assertOk()
            ->assertSeeLivewire(Show::class)
            ->assertSee('Budi Santoso');
    }

    public function test_email_must_be_unique(): void
    {
        $this->seedRelations();
        Applicant::factory()->create(['email' => 'duplikat@example.com']);

        ['campus' => $campus, 'level' => $level, 'program' => $program, 'major' => $major] = $this->seedRelations();

        Livewire::test(Form::class)
            ->set([
                'full_name' => 'Duplikat User',
                'birth_place' => 'Makassar',
                'birth_date' => '2001-01-10',
                'gender' => Gender::Male->value,
                'campus_id' => $campus->id,
                'education_level_id' => $level->id,
                'study_program_id' => $program->id,
                'major_id' => $major->id,
                'email' => 'duplikat@example.com',
                'phone' => '081200000001',
                'domicile_address' => 'Jl. Domisili 1',
                'identity_address' => 'Jl. KTP 1',
                'step' => 4,
            ])
            ->call('save')
            ->assertHasErrors(['email']);
    }
}
