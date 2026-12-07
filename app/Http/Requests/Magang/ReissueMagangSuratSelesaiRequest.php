<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class ReissueMagangSuratSelesaiRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'penandatangan_id' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'penandatangan_id.required' => 'Pilih penandatangan surat.',
            'penandatangan_id.uuid' => 'Pilih penandatangan yang aktif.',
            'reason.required' => 'Alasan penerbitan ulang wajib diisi.',
            'reason.min' => 'Alasan penerbitan ulang minimal :min karakter.',
            'reason.max' => 'Alasan penerbitan ulang maksimal :max karakter.',
        ];
    }
}
