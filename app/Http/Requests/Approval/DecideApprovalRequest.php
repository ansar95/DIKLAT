<?php

namespace App\Http\Requests\Approval;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\ApprovalDecision;
use Illuminate\Validation\Rule;

class DecideApprovalRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $decision = (string) $this->input('decision');
        $requiresNote = $decision !== ApprovalDecision::Approve->value;

        return [
            'decision' => ['required', Rule::enum(ApprovalDecision::class)],
            'notes' => [$requiresNote ? 'required' : 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'enum' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'decision' => 'Keputusan persetujuan',
            'notes' => 'Alasan',
        ];
    }
}
