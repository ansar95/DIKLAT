<?php

namespace App\Livewire\Profile;

use App\Actions\Applicant\UpdateApplicantAction;
use App\Actions\User\ResetUserPasswordAction;
use App\Actions\User\UpdateUserAction;
use App\DTOs\Applicant\ApplicantData;
use App\Http\Requests\User\UpdatePemohonProfileRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Campus;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Support\Enums\Gender;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Profil')]
class Edit extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public string $title = 'Profil Saya';

    public string $description = 'Perbarui informasi akun dan password.';

    public bool $isPemohon = false;

    public string $name = '';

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

    public bool $email_notifications = true;

    public string $password = '';

    public string $password_confirmation = '';

    public $avatar = null;

    public bool $remove_avatar = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->isPemohon = $user->isPemohon() && $user->applicant !== null;

        if ($this->isPemohon) {
            $this->title = 'Profil Pemohon';
            $this->description = 'Lihat dan perbarui data diri yang Anda daftarkan.';
            $this->fillFromPemohon($user);

            return;
        }

        $this->name = $user->name;
        $this->phone = $user->phone ?? '';
        $this->email = $user->email;
        $this->email_notifications = $user->email_notifications;
    }

    public function updatedCampusId(): void
    {
        $this->study_program_id = '';
        $this->major_id = '';
    }

    public function updatedStudyProgramId(): void
    {
        $this->major_id = '';
    }

    public function save(
        UpdateUserAction $updateUser,
        UpdateApplicantAction $updateApplicant,
        ResetUserPasswordAction $resetPassword,
    ): void {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if ($this->isPemohon) {
            $this->savePemohonProfile($user, $updateUser, $updateApplicant, $resetPassword);

            return;
        }

        $this->saveStaffProfile($user, $updateUser, $resetPassword);
    }

    public function render()
    {
        $campuses = collect();
        $studyPrograms = collect();
        $majors = collect();

        if ($this->isPemohon) {
            $campuses = Campus::query()->active()->orderBy('name')->get(['id', 'name']);
            $studyPrograms = $this->campus_id
                ? StudyProgram::query()->where('campus_id', $this->campus_id)->active()->orderBy('name')->get(['id', 'name'])
                : collect();
            $majors = $this->study_program_id
                ? Major::query()->where('study_program_id', $this->study_program_id)->active()->orderBy('name')->get(['id', 'name'])
                : collect();
        }

        return view('livewire.profile.edit', [
            'user' => auth()->user(),
            'campuses' => $campuses,
            'studyPrograms' => $studyPrograms,
            'majors' => $majors,
            'genders' => Gender::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function fillFromPemohon(User $user): void
    {
        $applicant = $user->applicant;
        abort_unless($applicant !== null, 404);

        $this->full_name = $applicant->full_name;
        $this->name = $applicant->full_name;
        $this->nim = (string) ($applicant->nim ?? '');
        $this->phone = (string) ($applicant->phone ?? $user->phone ?? '');
        $this->email = (string) ($applicant->email ?? $user->email);
        $this->birth_place = (string) ($applicant->birth_place ?? '');
        $this->birth_date = $applicant->birth_date?->format('Y-m-d') ?? '';
        $this->gender = $applicant->gender?->value ?? '';
        $this->campus_id = (string) ($applicant->campus_id ?? '');
        $this->study_program_id = (string) ($applicant->study_program_id ?? '');
        $this->major_id = (string) ($applicant->major_id ?? '');
        $this->domicile_address = (string) ($applicant->domicile_address ?? '');
        $this->email_notifications = $user->email_notifications;
    }

    protected function saveStaffProfile(
        User $user,
        UpdateUserAction $updateUser,
        ResetUserPasswordAction $resetPassword,
    ): void {
        $data = [
            'name' => $this->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $this->phone ?: null,
            'is_active' => $user->is_active,
            'work_unit' => $user->work_unit,
            'position' => $user->position,
            'email_notifications' => $this->email_notifications,
            'remove_avatar' => $this->remove_avatar,
            'id' => $user->id,
        ];

        if ($this->password) {
            $data['password'] = $this->password;
            $data['password_confirmation'] = $this->password_confirmation;
        }

        $validated = $this->validateFormRequest(UpdateProfileRequest::class, $data);

        $updateUser->execute(
            $user->id,
            [
                'name' => $validated['name'],
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $user->is_active,
                'work_unit' => $user->work_unit,
                'position' => $user->position,
                'email_notifications' => $validated['email_notifications'] ?? $this->email_notifications,
            ],
            $this->avatar,
            $this->remove_avatar,
        );

        if (! empty($validated['password'])) {
            $resetPassword->execute($user->id, $validated['password']);
        }

        $this->resetPasswordFields();
        $this->toastSuccess('Profil berhasil diperbarui.');
    }

    protected function savePemohonProfile(
        User $user,
        UpdateUserAction $updateUser,
        UpdateApplicantAction $updateApplicant,
        ResetUserPasswordAction $resetPassword,
    ): void {
        $applicant = $user->applicant;
        abort_unless($applicant !== null, 404);

        $payload = [
            'full_name' => $this->full_name,
            'nim' => $this->nim,
            'phone' => $this->phone,
            'email' => $this->email,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date,
            'gender' => $this->gender,
            'campus_id' => $this->campus_id,
            'study_program_id' => $this->study_program_id,
            'major_id' => $this->major_id,
            'domicile_address' => $this->domicile_address,
            'email_notifications' => $this->email_notifications,
            'remove_avatar' => $this->remove_avatar,
        ];

        if ($this->password) {
            $payload['password'] = $this->password;
            $payload['password_confirmation'] = $this->password_confirmation;
        }

        $validated = $this->validateFormRequest(UpdatePemohonProfileRequest::class, $payload);

        DB::transaction(function () use ($user, $applicant, $validated, $updateUser, $updateApplicant, $resetPassword): void {
            $updateApplicant->execute($applicant->id, ApplicantData::fromArray([
                'full_name' => $validated['full_name'],
                'nim' => $validated['nim'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'gender' => $validated['gender'],
                'domicile_address' => $validated['domicile_address'],
                'identity_address' => $validated['domicile_address'],
                'campus_id' => $validated['campus_id'],
                'education_level_id' => $applicant->education_level_id,
                'study_program_id' => $validated['study_program_id'],
                'major_id' => $validated['major_id'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'is_active' => $applicant->is_active,
                'internal_notes' => $applicant->internal_notes,
                'user_id' => $user->id,
            ]));

            $updateUser->execute(
                $user->id,
                [
                    'name' => $validated['full_name'],
                    'username' => $user->username,
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'is_active' => $user->is_active,
                    'work_unit' => $user->work_unit,
                    'position' => $user->position,
                    'email_notifications' => $validated['email_notifications'] ?? $this->email_notifications,
                ],
                $this->avatar,
                $this->remove_avatar,
            );

            if (! empty($validated['password'])) {
                $resetPassword->execute($user->id, $validated['password']);
            }
        });

        $this->name = $validated['full_name'];
        $this->resetPasswordFields();
        $this->toastSuccess('Profil pemohon berhasil diperbarui.');
    }

    protected function resetPasswordFields(): void
    {
        $this->password = '';
        $this->password_confirmation = '';
        $this->avatar = null;
        $this->remove_avatar = false;
    }
}
