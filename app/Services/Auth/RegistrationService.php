<?php

namespace App\Services\Auth;

use App\DTOs\Applicant\ApplicantData;
use App\Events\User\UserCreated;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Role;
use App\Models\User;
use App\Services\Applicant\ApplicantService;
use App\Services\Concerns\BaseService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class RegistrationService extends BaseService
{
    public function __construct(
        protected ApplicantService $applicantService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, bool $loginAfter = true): User
    {
        return DB::transaction(function () use ($data, $loginAfter) {
            $role = Role::query()->where('name', 'Pemohon')->first();

            if (! $role) {
                throw ValidationException::withMessages([
                    'email' => ['Role Pemohon belum tersedia. Hubungi administrator.'],
                ]);
            }

            $educationLevelId = $data['education_level_id']
                ?? EducationLevel::query()->active()->orderBy('sort_order')->value('id');

            if (! $educationLevelId) {
                throw ValidationException::withMessages([
                    'campus_id' => ['Data jenjang pendidikan belum tersedia. Hubungi administrator.'],
                ]);
            }

            $major = Major::query()->with('studyProgram')->find($data['major_id']);
            if (! $major || (string) $major->study_program_id !== (string) $data['study_program_id']) {
                throw ValidationException::withMessages([
                    'major_id' => ['Jurusan tidak sesuai dengan program studi yang dipilih.'],
                ]);
            }

            if ((string) $major->studyProgram?->campus_id !== (string) $data['campus_id']) {
                throw ValidationException::withMessages([
                    'study_program_id' => ['Program studi tidak sesuai dengan kampus yang dipilih.'],
                ]);
            }

            $username = $this->uniqueUsernameFromNim((string) $data['nim']);
            $domicile = (string) $data['domicile_address'];

            /** @var User $user */
            $user = User::query()->create([
                'name' => $data['full_name'],
                'username' => $username,
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'is_active' => true,
                'email_notifications' => true,
                'activated_at' => now(),
                'email_verified_at' => now(),
            ]);

            // Pendaftar publik hanya mendapat role Pemohon (tanpa role/izin staff).
            $user->syncRoles([$role]);
            $user->syncPermissions([]);
            $user->permissionOverrides()->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->applicantService->createFromDto(ApplicantData::fromArray([
                'full_name' => $data['full_name'],
                'nim' => $data['nim'],
                'birth_place' => $data['birth_place'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'domicile_address' => $domicile,
                'identity_address' => $domicile,
                'campus_id' => $data['campus_id'],
                'education_level_id' => $educationLevelId,
                'study_program_id' => $data['study_program_id'],
                'major_id' => $data['major_id'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'is_active' => true,
                'user_id' => $user->id,
            ]));

            event(new UserCreated($user, $data['password']));

            if ($loginAfter) {
                Auth::login($user);

                if (request()->hasSession()) {
                    request()->session()->regenerate();
                }
            }

            return $user->fresh(['roles', 'applicant']);
        });
    }

    protected function uniqueUsernameFromNim(string $nim): string
    {
        $base = Str::lower(preg_replace('/[^A-Za-z0-9]/', '', $nim) ?: 'pemohon');
        $base = Str::limit($base, 40, '');
        $username = $base;
        $i = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = Str::limit($base, 36, '').$i;
            $i++;
        }

        return $username;
    }
}
