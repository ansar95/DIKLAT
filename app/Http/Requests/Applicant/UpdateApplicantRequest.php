<?php

namespace App\Http\Requests\Applicant;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\Gender;
use Illuminate\Validation\Rule;

class UpdateApplicantRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);
        $id = $this->input('id');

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
            'email' => ['required', 'email', 'max:255', Rule::unique('applicants', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/', Rule::unique('applicants', 'phone')->ignore($id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
            'is_active' => ['sometimes', 'boolean'],
            'internal_notes' => ['nullable', 'string'],
            'remove_photo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return (new StoreApplicantRequest)->messages();
    }

    public function attributes(): array
    {
        return array_merge((new StoreApplicantRequest)->attributes(), [
            'remove_photo' => 'Hapus pas foto',
        ]);
    }
}
