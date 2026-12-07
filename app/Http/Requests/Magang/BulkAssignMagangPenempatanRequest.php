<?php

namespace App\Http\Requests\Magang;

class BulkAssignMagangPenempatanRequest extends SaveMagangPenempatanRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'peserta_ids' => ['required', 'array', 'min:1'],
            'peserta_ids.*' => ['uuid'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'peserta_ids.required' => 'Pilih minimal satu peserta.',
            'peserta_ids.min' => 'Pilih minimal satu peserta.',
        ]);
    }
}
