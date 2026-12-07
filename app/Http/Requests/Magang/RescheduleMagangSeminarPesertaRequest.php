<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class RescheduleMagangSeminarPesertaRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'target_jadwal_id' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_jadwal_id.required' => 'Pilih jadwal seminar tujuan.',
            'reason.max' => 'Keterangan maksimal :max karakter.',
        ];
    }
}
