<?php

namespace App\Http\Requests\Verification;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Validation\Rule;

class VerifyDocumentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'document_id' => ['required', 'uuid', 'exists:application_documents,id'],
            'status' => ['required', Rule::enum(DocumentVerificationStatus::class)],
            'notes' => [
                Rule::requiredIf(fn () => in_array(
                    $this->input('status'),
                    [
                        DocumentVerificationStatus::RevisionRequired->value,
                        DocumentVerificationStatus::Rejected->value,
                    ],
                    true,
                )),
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
            'required_if' => ':attribute wajib diisi untuk status ini.',
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'enum' => ':attribute tidak valid.',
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
