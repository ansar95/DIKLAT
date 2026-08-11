<?php

namespace App\Http\Requests\Applicant;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\Gender;
use Illuminate\Validation\Rule;

class StoreApplicantRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);

        return [
            'full_name' => ['required', 'string', 'max:255'],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'domicile_address' => ['required', 'string'],
            'identity_address' => ['required', 'string'],
            'campus_id' => ['required', 'uuid', 'exists:campuses,id'],
            'education_level_id' => ['required', 'uuid', 'exists:education_levels,id'],
            'study_program_id' => ['required', 'uuid', 'exists:study_programs,id'],
            'major_id' => ['required', 'uuid', 'exists:majors,id'],
            'email' => ['required', 'email', 'max:255', Rule::unique('applicants', 'email')],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/', Rule::unique('applicants', 'phone')],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
            'is_active' => ['sometimes', 'boolean'],
            'internal_notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'unique' => ':attribute sudah digunakan.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before' => ':attribute harus sebelum hari ini.',
            'exists' => ':attribute tidak ditemukan pada master data.',
            'uuid' => ':attribute tidak valid.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG, JPEG, atau PNG.',
            'max' => ':attribute melebihi batas yang diizinkan.',
            'regex' => 'Format :attribute tidak valid.',
            'enum' => ':attribute tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'Nama lengkap',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'domicile_address' => 'Alamat domisili',
            'identity_address' => 'Alamat KTP',
            'campus_id' => 'Asal kampus',
            'education_level_id' => 'Jenjang pendidikan',
            'study_program_id' => 'Program studi',
            'major_id' => 'Jurusan',
            'email' => 'Email',
            'phone' => 'Nomor handphone',
            'photo' => 'Pas foto',
            'is_active' => 'Status pemohon',
            'internal_notes' => 'Catatan internal',
        ];
    }
}
