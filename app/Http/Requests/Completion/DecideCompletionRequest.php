<?php

namespace App\Http\Requests\Completion;

use App\DTOs\Completion\CompletionDecisionData;
use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class DecideCompletionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([
                CompletionDecisionData::APPROVE,
                CompletionDecisionData::REVISION,
                CompletionDecisionData::REJECT,
            ])],
            'notes' => [
                Rule::requiredIf(fn () => in_array($this->input('decision'), [
                    CompletionDecisionData::REVISION,
                    CompletionDecisionData::REJECT,
                ], true)),
                'nullable',
                'string',
                'max:3000',
            ],
            'data_revision_required' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'decision' => 'Keputusan',
            'notes' => 'Catatan',
            'data_revision_required' => 'Revisi data pelaksanaan',
        ];
    }
}
