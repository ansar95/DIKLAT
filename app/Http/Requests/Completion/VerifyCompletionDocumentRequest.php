<?php

namespace App\Http\Requests\Completion;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Validation\Rule;

class VerifyCompletionDocumentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'document_id' => ['required', 'uuid', 'exists:activity_completion_documents,id'],
            'status' => ['required', Rule::in([
                DocumentVerificationStatus::Approved->value,
                DocumentVerificationStatus::RevisionRequired->value,
                DocumentVerificationStatus::Rejected->value,
            ])],
            'notes' => [
                Rule::requiredIf(fn () => in_array($this->input('status'), [
                    DocumentVerificationStatus::RevisionRequired->value,
                    DocumentVerificationStatus::Rejected->value,
                ], true)),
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
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'document_id' => 'Dokumen',
            'status' => 'Status verifikasi',
            'notes' => 'Catatan verifikasi',
        ];
    }
}
