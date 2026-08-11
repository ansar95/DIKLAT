<?php

namespace App\Http\Requests\Tariff;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class DetermineTariffRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'tariff_id' => ['required', 'uuid', 'exists:tariffs,id'],
            'bank_account_id' => ['required', 'uuid', 'exists:bank_accounts,id'],
            'final_base_amount' => ['required', 'numeric', 'min:0'],
            'base_amount' => ['nullable', 'numeric', 'min:0'],
            'adjustment_reason' => [
                Rule::requiredIf(function () {
                    $base = (float) $this->input('base_amount', $this->input('final_base_amount'));
                    $final = (float) $this->input('final_base_amount');

                    return abs($base - $final) > 0.009;
                }),
                'nullable',
                'string',
                'max:2000',
            ],
            'additional_fees' => ['nullable', 'array'],
            'additional_fees.*.name' => ['nullable', 'string', 'max:255'],
            'additional_fees.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payment_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi.',
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh negatif.',
            'max' => ':attribute terlalu panjang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tariff_id' => 'Tarif',
            'bank_account_id' => 'Rekening tujuan',
            'final_base_amount' => 'Nominal akhir',
            'adjustment_reason' => 'Alasan perubahan nominal',
            'additional_fees' => 'Biaya lain',
            'additional_fees.*.name' => 'Nama biaya lain',
            'additional_fees.*.amount' => 'Nominal biaya lain',
            'payment_notes' => 'Catatan pembayaran',
        ];
    }
}
