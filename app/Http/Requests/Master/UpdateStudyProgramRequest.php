<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyProgramRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'campus_id' => 'sometimes|required|uuid|exists:campuses,id',
            'code' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('study_programs', 'name')->where(fn ($query) => $query->where('campus_id', $this->input('campus_id')))->ignore($this->input('id'))],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'boolean' => ':attribute harus berupa true atau false.',
            'integer' => ':attribute harus berupa angka bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max karakter.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute tidak ditemukan.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute harus sama atau setelah :date.',
        ];
    }

    public function attributes(): array
    {
        return [
            'campus_id' => 'Kampus',
            'name' => 'Nama',
            'code' => 'Kode',
            'is_active' => 'Status Aktif',
        ];
    }
}
