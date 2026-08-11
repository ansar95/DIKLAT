<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
class UpdateTariffRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'service_id' => 'sometimes|required|uuid|exists:services,id',
            'amount' => 'sometimes|required|numeric|min:0',
            'effective_date' => 'sometimes|required|date',
            'is_active' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'boolean' => ':attribute harus berupa true atau false.',
            'integer' => ':attribute harus berupa angka bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max karakter.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute tidak ditemukan.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute harus sama atau setelah :date.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'Layanan',
            'amount' => 'Nominal',
            'effective_date' => 'Tanggal Berlaku',
            'is_active' => 'Status Aktif',
            'notes' => 'Catatan',
        ];
    }
}
