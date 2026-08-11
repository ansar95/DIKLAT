<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Register;
use App\Models\Applicant;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Support\Enums\Gender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class LandingAndRegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{campus: Campus, program: StudyProgram, major: Major}
     */
    protected function seedAcademic(): array
    {
        EducationLevel::factory()->create(['is_active' => true, 'sort_order' => 1]);
        $campus = Campus::factory()->create(['is_active' => true]);
        $program = StudyProgram::factory()->create([
            'campus_id' => $campus->id,
            'is_active' => true,
        ]);
        $major = Major::factory()->create([
            'study_program_id' => $program->id,
            'is_active' => true,
        ]);

        return compact('campus', 'program', 'major');
    }

    public function test_landing_page_is_public(): void
    {
        Auth::logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeLivewire(\App\Livewire\Auth\Landing::class)
            ->assertSee('Masuk')
            ->assertSee('Buat Akun');
    }

    public function test_guest_can_register_applicant_profile(): void
    {
        Auth::logout();
        ['campus' => $campus, 'program' => $program, 'major' => $major] = $this->seedAcademic();

        Livewire::test(Register::class)
            ->set('full_name', 'Pemohon Baru')
            ->set('nim', 'NIM2026001')
            ->set('phone', '08123456789')
            ->set('email', 'pemohonbaru@example.com')
            ->set('birth_place', 'Makassar')
            ->set('birth_date', '2000-01-15')
            ->set('gender', Gender::Male->value)
            ->set('campus_id', $campus->id)
            ->set('study_program_id', $program->id)
            ->set('major_id', $major->id)
            ->set('domicile_address', 'Jl. Contoh No. 1, Makassar')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'pemohonbaru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('Pemohon'));
        $this->assertSame(1, $user->roles()->count());
        $this->assertFalse($user->hasRole('Super Admin'));
        $this->assertFalse($user->hasRole('Admin Diklat'));
        $this->assertTrue($user->can('applications.create'));
        $this->assertFalse($user->can('master_data.view'));
        $this->assertFalse($user->can('users.view'));
        $this->assertFalse($user->can('verification.view'));
        $this->assertAuthenticatedAs($user);

        $applicant = Applicant::query()->where('nim', 'NIM2026001')->first();
        $this->assertNotNull($applicant);
        $this->assertSame($user->id, $applicant->user_id);
        $this->assertSame($campus->id, $applicant->campus_id);
        $this->assertSame($major->id, $applicant->major_id);
    }

    public function test_register_page_requires_guest(): void
    {
        $this->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_register_page_shows_applicant_fields(): void
    {
        Auth::logout();

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Nama Lengkap')
            ->assertSee('NIM')
            ->assertSee('Asal Kampus')
            ->assertSee('Program Studi')
            ->assertSee('Jurusan')
            ->assertSee('Alamat Domisili');
    }
}
