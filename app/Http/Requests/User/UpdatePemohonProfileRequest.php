<?php

namespace App\Http\Requests\User;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\Gender;
use Illuminate\Validation\Rule;

class UpdatePemohonProfileRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $userId = auth()->id();
        $applicantId = auth()->user()?->applicant?->id;
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);

        return [
            'full_name' => ['required', 'string', 'max:255'],
            'nim' => [
                'required',
                'string',
                'max:50',
                Rule::unique('applicants', 'nim')->ignore($applicantId),
            ],
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s]+$/',
                Rule::unique('applicants', 'phone')->ignore($applicantId),
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('applicants', 'email')->ignore($applicantId),
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'campus_id' => ['required', 'uuid', Rule::exists('campuses', 'id')],
            'study_program_id' => [
                'required',
                'uuid',
                Rule::exists('study_programs', 'id')->where(fn ($q) => $q->where('campus_id', $this->input('campus_id'))),
            ],
            'major_id' => [
                'required',
                'uuid',
                Rule::exists('majors', 'id')->where(fn ($q) => $q->where('study_program_id', $this->input('study_program_id'))),
            ],
            'domicile_address' => ['required', 'string', 'max:2000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
            'remove_avatar' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'email_notifications' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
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
            'avatar' => 'Avatar',
            'password' => 'Password baru',
        ];
    }
}
