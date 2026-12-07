<?php

namespace App\Http\Requests\Magang;

use App\DTOs\Magang\MagangSeminarDecisionData;
use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class DecideMagangSeminarRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(MagangSeminarDecisionData::decisions())],
            'notes' => [
                Rule::requiredIf(fn () => in_array($this->input('decision'), [MagangSeminarDecisionData::REVISION, MagangSeminarDecisionData::REJECT], true)),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
            'notes.required' => $this->input('decision') === MagangSeminarDecisionData::REJECT
                ? 'Alasan penolakan wajib diisi.'
                : 'Catatan revisi wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'decision' => 'Keputusan',
            'notes' => 'Catatan',
        ];
    }
}
