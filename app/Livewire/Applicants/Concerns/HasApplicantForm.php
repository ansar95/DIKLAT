<?php

namespace App\Livewire\Applicants\Concerns;

use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Support\Enums\Gender;
use Livewire\WithFileUploads;

trait HasApplicantForm
{
    use ValidatesWithFormRequest;
    use WithFileUploads;

    public int $step = 1;

    public string $full_name = '';

    public string $birth_place = '';

    public string $birth_date = '';

    public string $gender = '';

    public string $domicile_address = '';

    public string $identity_address = '';

    public string $campus_id = '';

    public string $education_level_id = '';

    public string $study_program_id = '';

    public string $major_id = '';

    public string $email = '';

    public string $phone = '';

    public $photo = null;

    public ?string $existingPhotoUrl = null;

    public bool $remove_photo = false;

    public bool $is_active = true;

    public string $internal_notes = '';

    public function updatedCampusId(): void
    {
        $this->study_program_id = '';
        $this->major_id = '';
    }

    public function updatedStudyProgramId(): void
    {
        $this->major_id = '';
    }

    public function clearPhoto(): void
    {
        $this->photo = null;
        $this->remove_photo = true;
        $this->existingPhotoUrl = null;
    }

    public function nextStep(): void
    {
        $this->validateStep($this->step);
        $this->step = min(4, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function goToStep(int $step): void
    {
        if ($step < 1 || $step > 4) {
            return;
        }

        if ($step > $this->step) {
            for ($current = $this->step; $current < $step; $current++) {
                $this->validateStep($current);
            }
        }

        $this->step = $step;
    }

    protected function validateStep(int $step): void
    {
        $rules = match ($step) {
            1 => [
                'full_name' => ['required', 'string', 'max:255'],
                'birth_place' => ['required', 'string', 'max:255'],
                'birth_date' => ['required', 'date', 'before:today'],
                'gender' => ['required', 'in:male,female'],
            ],
            2 => [
                'campus_id' => ['required', 'uuid', 'exists:campuses,id'],
                'education_level_id' => ['required', 'uuid', 'exists:education_levels,id'],
                'study_program_id' => ['required', 'uuid', 'exists:study_programs,id'],
                'major_id' => ['required', 'uuid', 'exists:majors,id'],
            ],
            3 => [
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
                'domicile_address' => ['required', 'string'],
                'identity_address' => ['required', 'string'],
            ],
            default => [],
        };

        if ($rules !== []) {
            $this->validate($rules, [
                'required' => ':attribute wajib diisi.',
                'email' => ':attribute harus berupa email yang valid.',
                'before' => ':attribute harus sebelum hari ini.',
                'exists' => ':attribute tidak ditemukan.',
                'regex' => 'Format :attribute tidak valid.',
                'in' => ':attribute tidak valid.',
            ], [
                'full_name' => 'Nama lengkap',
                'birth_place' => 'Tempat lahir',
                'birth_date' => 'Tanggal lahir',
                'gender' => 'Jenis kelamin',
                'campus_id' => 'Asal kampus',
                'education_level_id' => 'Jenjang pendidikan',
                'study_program_id' => 'Program studi',
                'major_id' => 'Jurusan',
                'email' => 'Email',
                'phone' => 'Nomor handphone',
                'domicile_address' => 'Alamat domisili',
                'identity_address' => 'Alamat KTP',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(): array
    {
        return [
            'full_name' => $this->full_name,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date,
            'gender' => $this->gender,
            'domicile_address' => $this->domicile_address,
            'identity_address' => $this->identity_address,
            'campus_id' => $this->campus_id,
            'education_level_id' => $this->education_level_id,
            'study_program_id' => $this->study_program_id,
            'major_id' => $this->major_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'internal_notes' => $this->internal_notes ?: null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formLookups(): array
    {
        return [
            'campuses' => Campus::query()->active()->orderBy('name')->get(['id', 'name']),
            'educationLevels' => EducationLevel::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'studyPrograms' => $this->campus_id
                ? StudyProgram::query()->where('campus_id', $this->campus_id)->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'majors' => $this->study_program_id
                ? Major::query()->where('study_program_id', $this->study_program_id)->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'genders' => Gender::cases(),
            'maxUploadKb' => (int) config('diklat.uploads.max_kb', 5120),
        ];
    }
}
