<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\Gender;
use Illuminate\Validation\Rule;

class SubmitMagangRevisionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $maxKb = (int) config('diklat.uploads.max_kb', 2048);
        $rules = [
            'edit_data' => ['boolean'],
            'documents' => ['array'],
            'documents.*' => ['nullable', 'file', 'max:'.$maxKb],
        ];

        if (! $this->boolean('edit_data')) {
            return $rules;
        }

        return array_merge($rules, [
            'data.full_name' => ['required', 'string', 'max:255'],
            'data.nim' => ['nullable', 'string', 'max:50'],
            'data.birth_place' => ['nullable', 'string', 'max:100'],
            'data.birth_date' => ['nullable', 'date', 'before:today'],
            'data.gender' => ['required', Rule::enum(Gender::class)],
            'data.address' => ['nullable', 'string', 'max:1000'],
            'data.phone' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^\+?[0-9][0-9\-\s]{6,}$/'],
            'data.email' => ['nullable', 'email', 'max:255'],
            'data.education_level_id' => ['required', 'uuid', 'exists:education_levels,id'],
            'data.study_program_id' => ['required', 'uuid', 'exists:study_programs,id'],
            'data.major_id' => ['nullable', 'uuid', 'exists:majors,id'],
        ]);
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'max' => ':attribute maksimal :max karakter.',
            'documents.*.max' => 'Ukuran file maksimal :max KB.',
            'documents.*.file' => 'File tidak valid.',
            'data.birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'data.phone.regex' => 'Nomor HP tidak valid. Gunakan angka, contoh 081234567890.',
            'data.phone.min' => 'Nomor HP minimal :min digit.',
            'data.phone.max' => 'Nomor HP maksimal :max karakter.',
            'data.gender.enum' => 'Jenis kelamin tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'data.full_name' => 'Nama lengkap',
            'data.nim' => 'NIM',
            'data.birth_place' => 'Tempat lahir',
            'data.birth_date' => 'Tanggal lahir',
            'data.gender' => 'Jenis kelamin',
            'data.address' => 'Alamat',
            'data.phone' => 'Nomor HP',
            'data.email' => 'Email',
            'data.education_level_id' => 'Jenjang pendidikan',
            'data.study_program_id' => 'Program studi',
            'data.major_id' => 'Jurusan',
        ];
    }
}
