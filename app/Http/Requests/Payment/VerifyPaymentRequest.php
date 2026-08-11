<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\PaymentVerificationDecision;
use Illuminate\Validation\Rule;

class VerifyPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $decision = (string) $this->input('decision');
        $requiresNote = in_array($decision, [
            PaymentVerificationDecision::RequestReupload->value,
            PaymentVerificationDecision::Reject->value,
        ], true);

        return [
            'decision' => ['required', Rule::enum(PaymentVerificationDecision::class)],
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
            'decision' => 'Keputusan verifikasi',
            'notes' => 'Catatan verifikasi',
        ];
    }
}
