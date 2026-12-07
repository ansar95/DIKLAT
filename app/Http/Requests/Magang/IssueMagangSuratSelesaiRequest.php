<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class IssueMagangSuratSelesaiRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'penandatangan_id' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'penandatangan_id.required' => 'Pilih penandatangan surat.',
            'penandatangan_id.uuid' => 'Pilih penandatangan yang aktif.',
        ];
    }
}
