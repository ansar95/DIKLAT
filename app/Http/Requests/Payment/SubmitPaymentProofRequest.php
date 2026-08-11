<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\Concerns\BaseFormRequest;

class SubmitPaymentProofRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $mimes = implode(',', config('diklat.payment.proof_mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxKb = (int) config('diklat.payment.proof_max_kb', 2048);
        $requiresProof = (bool) $this->input('requires_proof', true);

        return [
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'sender_bank' => ['required', 'string', 'max:100'],
            'sender_account_name' => ['required', 'string', 'max:150'],
            'transfer_amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof' => array_values(array_filter([
                $requiresProof ? 'required' : 'nullable',
                'file',
                'mimes:'.$mimes,
                'max:'.$maxKb,
            ])),
            'remove_proof' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => ':attribute tidak boleh melebihi tanggal hari ini.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute melebihi batas yang diizinkan.',
            'file' => ':attribute harus berupa file.',
            'mimes' => ':attribute harus berformat JPG, JPEG, PNG, atau PDF.',
        ];
    }

    public function attributes(): array
    {
        return [
            'transfer_date' => 'Tanggal transfer',
            'sender_bank' => 'Nama bank pengirim',
            'sender_account_name' => 'Nama pemilik rekening pengirim',
            'transfer_amount' => 'Nominal transfer',
            'notes' => 'Catatan',
            'proof' => 'Bukti pembayaran',
        ];
    }
}
