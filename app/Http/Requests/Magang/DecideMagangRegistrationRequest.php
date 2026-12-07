<?php

namespace App\Http\Requests\Magang;

use App\Actions\Magang\DecideMagangRegistrationAction;
use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class DecideMagangRegistrationRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                DecideMagangRegistrationAction::APPROVE,
                DecideMagangRegistrationAction::REVISION,
                DecideMagangRegistrationAction::REJECT,
            ])],
            'notes' => [
                Rule::requiredIf(fn () => $this->input('status') === DecideMagangRegistrationAction::REJECT),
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
            'notes.required' => 'Alasan penolakan wajib diisi.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'Keputusan',
            'notes' => 'Catatan',
        ];
    }
}
