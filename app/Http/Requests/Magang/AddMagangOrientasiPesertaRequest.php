<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class AddMagangOrientasiPesertaRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'peserta_ids' => ['required', 'array', 'min:1', 'max:200'],
            'peserta_ids.*' => ['required', 'string', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'peserta_ids.required' => 'Pilih minimal satu peserta.',
            'peserta_ids.min' => 'Pilih minimal satu peserta.',
            'peserta_ids.max' => 'Maksimal :max peserta per penambahan.',
        ];
    }
}
