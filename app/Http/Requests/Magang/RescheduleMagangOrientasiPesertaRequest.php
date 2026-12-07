<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class RescheduleMagangOrientasiPesertaRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'target_orientasi_id' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_orientasi_id.required' => 'Pilih jadwal orientasi tujuan.',
            'reason.max' => 'Keterangan maksimal :max karakter.',
        ];
    }
}
