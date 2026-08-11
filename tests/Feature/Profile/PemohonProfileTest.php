<?php

namespace Tests\Feature\Profile;

use App\Livewire\Profile\Edit;
use App\Models\Applicant;
use App\Models\Master\Campus;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Support\Enums\Gender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PemohonProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemohon_profile_page_shows_registration_data(): void
    {
        [$pemohon] = $this->createPemohonWithApplicant([
            'full_name' => 'Andi Pemohon',
            'nim' => 'NIM2026001',
            'phone' => '081234567890',
            'email' => 'andi.pemohon@example.com',
            'birth_place' => 'Makassar',
            'domicile_address' => 'Jl. Daya No. 1',
        ]);

        $this->actingAs($pemohon);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeLivewire(Edit::class)
            ->assertSee('Profil Pemohon')
            ->assertSee('Andi Pemohon')
            ->assertSee('NIM2026001')
            ->assertSee('Data Diri')
            ->assertSee('Data Akademik');
    }

    public function test_pemohon_can_update_profile_data(): void
    {
        [$pemohon, $applicant, $campus, $program, $major] = $this->createPemohonWithApplicant([
            'full_name' => 'Nama Lama',
            'nim' => 'NIM-LAMA',
            'phone' => '081111111111',
            'email' => 'lama@example.com',
            'birth_place' => 'Gowa',
            'domicile_address' => 'Alamat lama',
        ]);

        $newCampus = Campus::factory()->create(['name' => 'Kampus Baru']);
        $newProgram = StudyProgram::factory()->create([
            'campus_id' => $newCampus->id,
            'name' => 'Prodi Baru',
        ]);
        $newMajor = Major::factory()->create([
            'study_program_id' => $newProgram->id,
            'name' => 'Jurusan Baru',
        ]);

        $this->actingAs($pemohon);

        Livewire::test(Edit::class)
            ->assertSet('isPemohon', true)
            ->assertSet('full_name', 'Nama Lama')
            ->assertSet('nim', 'NIM-LAMA')
            ->set('full_name', 'Nama Baru')
            ->set('nim', 'NIM-BARU')
            ->set('phone', '082222222222')
            ->set('email', 'baru@example.com')
            ->set('birth_place', 'Makassar')
            ->set('birth_date', '2000-05-15')
            ->set('gender', Gender::Female->value)
            ->set('campus_id', $newCampus->id)
            ->set('study_program_id', $newProgram->id)
            ->set('major_id', $newMajor->id)
            ->set('domicile_address', 'Jl. Baru No. 10')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'full_name' => 'Nama Baru',
            'nim' => 'NIM-BARU',
            'phone' => '082222222222',
            'email' => 'baru@example.com',
            'birth_place' => 'Makassar',
            'campus_id' => $newCampus->id,
            'study_program_id' => $newProgram->id,
            'major_id' => $newMajor->id,
            'domicile_address' => 'Jl. Baru No. 10',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $pemohon->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '082222222222',
        ]);
    }

    public function test_staff_profile_remains_simple(): void
    {
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertDontSee('Data Akademik')
            ->assertDontSee('Asal Kampus');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Applicant, 2: Campus, 3: StudyProgram, 4: Major}
     */
    protected function createPemohonWithApplicant(array $overrides = []): array
    {
        $campus = Campus::factory()->create();
        $program = StudyProgram::factory()->create(['campus_id' => $campus->id]);
        $major = Major::factory()->create(['study_program_id' => $program->id]);

        $pemohon = User::factory()->create([
            'name' => $overrides['full_name'] ?? 'Pemohon Uji',
            'email' => $overrides['email'] ?? 'pemohon.uji@example.com',
            'phone' => $overrides['phone'] ?? '081234567890',
            'is_active' => true,
        ]);
        $pemohon->assignRole('Pemohon');

        $applicant = Applicant::factory()->create(array_merge([
            'user_id' => $pemohon->id,
            'full_name' => $pemohon->name,
            'email' => $pemohon->email,
            'phone' => $pemohon->phone,
            'nim' => 'NIM-DEFAULT',
            'birth_place' => 'Makassar',
            'birth_date' => '2001-01-01',
            'gender' => Gender::Male,
            'campus_id' => $campus->id,
            'study_program_id' => $program->id,
            'major_id' => $major->id,
            'domicile_address' => 'Alamat uji',
            'identity_address' => 'Alamat uji',
        ], $overrides));

        return [$pemohon, $applicant, $campus, $program, $major];
    }
}
