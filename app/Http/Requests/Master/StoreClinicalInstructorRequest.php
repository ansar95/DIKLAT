<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class StoreClinicalInstructorRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('clinical_instructors', 'identity_number')->ignore($this->input('id'))->whereNull('deleted_at')],
            'hospital_unit_id' => ['nullable', 'uuid', Rule::exists('hospital_units', 'id')->whereNull('deleted_at')],
            'position' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'boolean' => ':attribute harus berupa true atau false.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max karakter.',
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'identity_number' => 'NIP / Nomor Identitas',
            'hospital_unit_id' => 'Unit / Ruangan',
            'position' => 'Jabatan',
            'phone' => 'Nomor HP',
            'email' => 'Email',
            'is_active' => 'Status Aktif',
            'sort_order' => 'Urutan',
        ];
    }
}
