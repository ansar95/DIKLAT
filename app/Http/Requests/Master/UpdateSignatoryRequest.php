<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
class UpdateSignatoryRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'nip' => 'nullable|string|max:255',
            'position' => 'sometimes|required|string|max:255',
            'signature_path' => 'nullable|string|max:255',
            'stamp_path' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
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
            'name' => 'Nama',
            'nip' => 'NIP',
            'position' => 'Jabatan',
            'signature_path' => 'Path Tanda Tangan',
            'stamp_path' => 'Path Stempel',
            'is_active' => 'Status Aktif',
            'valid_from' => 'Berlaku Dari',
            'valid_until' => 'Berlaku Sampai',
        ];
    }
}
