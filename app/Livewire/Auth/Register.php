<?php

namespace App\Livewire\Auth;

use App\Models\Master\Campus;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Services\Auth\RegistrationService;
use App\Support\Enums\Gender;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.landing')]
#[Title('Buat Akun')]
class Register extends Component
{
    public string $full_name = '';

    public string $nim = '';

    public string $phone = '';

    public string $email = '';

    public string $birth_place = '';

    public string $birth_date = '';

    public string $gender = '';

    public string $campus_id = '';

    public string $study_program_id = '';

    public string $major_id = '';

    public string $domicile_address = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function updatedCampusId(): void
    {
        $this->study_program_id = '';
        $this->major_id = '';
    }

    public function updatedStudyProgramId(): void
    {
        $this->major_id = '';
    }

    public function register(RegistrationService $registrationService): void
    {
        $validated = $this->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50', Rule::unique('applicants', 'nim')],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/', Rule::unique('applicants', 'phone'), Rule::unique('users', 'phone')],
            'email' => ['required', 'email', 'max:255', Rule::unique('applicants', 'email'), Rule::unique('users', 'email')],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'campus_id' => ['required', 'uuid', Rule::exists('campuses', 'id')],
            'study_program_id' => [
                'required',
                'uuid',
                Rule::exists('study_programs', 'id')->where(fn ($q) => $q->where('campus_id', $this->campus_id)),
            ],
            'major_id' => [
                'required',
                'uuid',
                Rule::exists('majors', 'id')->where(fn ($q) => $q->where('study_program_id', $this->study_program_id)),
            ],
            'domicile_address' => ['required', 'string', 'max:2000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'full_name' => 'Nama lengkap',
            'nim' => 'NIM',
            'phone' => 'Nomor HP',
            'email' => 'Email',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'campus_id' => 'Asal kampus',
            'study_program_id' => 'Program studi',
            'major_id' => 'Jurusan',
            'domicile_address' => 'Alamat domisili',
            'password' => 'Password',
        ]);

        $registrationService->register($validated);

        session()->regenerate();

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        $campuses = Campus::query()->active()->orderBy('name')->get(['id', 'name']);
        $studyPrograms = $this->campus_id
            ? StudyProgram::query()->where('campus_id', $this->campus_id)->active()->orderBy('name')->get(['id', 'name'])
            : collect();
        $majors = $this->study_program_id
            ? Major::query()->where('study_program_id', $this->study_program_id)->active()->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.auth.register', [
            'campuses' => $campuses,
            'studyPrograms' => $studyPrograms,
            'majors' => $majors,
            'genders' => Gender::cases(),
        ])->layout('components.layouts.landing', [
            'title' => 'Buat Akun · '.config('diklat.name'),
        ]);
    }
}
