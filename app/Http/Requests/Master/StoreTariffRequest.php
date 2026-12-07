<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\TariffCategory;
use Illuminate\Validation\Rule;

class StoreTariffRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $internship = fn () => $this->tariffCategory() === TariffCategory::Internship;

        return [
            'category' => ['sometimes', 'required', Rule::in(TariffCategory::values())],
            'service_id' => [
                Rule::requiredIf(fn () => $this->tariffCategory()->requiresService()),
                'nullable',
                'uuid',
                'exists:services,id',
            ],
            'code' => [
                Rule::requiredIf($internship),
                'nullable',
                'string',
                'max:50',
                Rule::unique('tariffs', 'code')->whereNull('deleted_at')->ignore($this->input('id')),
            ],
            'name' => [Rule::requiredIf($internship), 'nullable', 'string', 'max:255'],
            'amount' => 'required|numeric|min:0|max:9999999999999',
            'bank_account_id' => [
                Rule::requiredIf($internship),
                'nullable',
                'uuid',
                Rule::exists('bank_accounts', 'id')->whereNull('deleted_at'),
            ],
            'effective_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:effective_date',
            'is_active' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ];
    }

    protected function tariffCategory(): TariffCategory
    {
        return TariffCategory::tryFrom((string) $this->input('category', TariffCategory::Application->value))
            ?? TariffCategory::Application;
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
            'amount.max' => 'Nominal terlalu besar.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute tidak ditemukan.',
            'in' => ':attribute tidak valid.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute harus sama atau setelah :date.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category' => 'Kategori',
            'service_id' => 'Layanan',
            'code' => 'Kode Tarif',
            'name' => 'Nama Tarif',
            'amount' => 'Nominal',
            'bank_account_id' => 'Rekening',
            'effective_date' => 'Tanggal Berlaku',
            'end_date' => 'Tanggal Berakhir',
            'is_active' => 'Status Aktif',
            'notes' => 'Catatan',
        ];
    }
}
