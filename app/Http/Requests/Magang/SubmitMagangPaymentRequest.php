<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class SubmitMagangPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $mimes = implode(',', (array) config('diklat.magang.payment.proof_mimes', ['pdf', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('diklat.magang.payment.proof_max_kb', 2048);

        return [
            'file' => ['required', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'sender_bank' => ['required', 'string', 'max:100'],
            'sender_name' => ['required', 'string', 'max:255'],
            'transfer_amount' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'file.required' => 'Bukti pembayaran wajib diunggah.',
            'file' => ':attribute harus berupa file.',
            'mimes' => 'Format :attribute harus: :values.',
            'file.max' => 'Ukuran :attribute maksimal :max KB.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'transfer_amount.max' => 'Nominal transfer terlalu besar.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => 'Bukti pembayaran',
            'transfer_date' => 'Tanggal transfer',
            'sender_bank' => 'Bank pengirim',
            'sender_name' => 'Nama pengirim',
            'transfer_amount' => 'Nominal transfer',
            'notes' => 'Catatan',
        ];
    }
}
