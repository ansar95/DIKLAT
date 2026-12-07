<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class DetermineMagangTariffRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $override = fn () => filter_var($this->input('override'), FILTER_VALIDATE_BOOLEAN);

        return [
            'tariff_id' => ['required', 'uuid', Rule::exists('tariffs', 'id')->where('category', 'internship')->whereNull('deleted_at')],
            'override' => ['boolean'],
            'amount' => [Rule::requiredIf($override), 'nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'override_reason' => [Rule::requiredIf($override), 'nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'tariff_id.required' => 'Pilih tarif magang terlebih dahulu.',
            'exists' => ':attribute tidak ditemukan.',
            'uuid' => ':attribute tidak valid.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'amount.max' => 'Nominal terlalu besar.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tariff_id' => 'Tarif',
            'amount' => 'Nominal transaksi',
            'override_reason' => 'Alasan perubahan nominal',
            'notes' => 'Catatan',
        ];
    }
}
