<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\MagangPembayaranStatus;
use Illuminate\Validation\Rule;

class VerifyMagangPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $decisions = array_map(fn (MagangPembayaranStatus $status) => $status->value, MagangPembayaranStatus::decisions());

        return [
            'decision' => ['required', Rule::in($decisions)],
            'notes' => [
                Rule::requiredIf(fn () => MagangPembayaranStatus::tryFrom((string) $this->input('decision'))?->requiresNote() === true),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'notes.required' => 'Alasan wajib diisi untuk keputusan ini.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'decision' => 'Keputusan',
            'notes' => 'Alasan',
        ];
    }
}
