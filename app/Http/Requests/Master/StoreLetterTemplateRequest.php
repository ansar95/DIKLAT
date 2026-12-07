<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\LetterType;
use Illuminate\Validation\Rule;

class StoreLetterTemplateRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'service_id' => 'nullable|uuid|exists:services,id',
            'letter_type' => ['sometimes', 'required', Rule::enum(LetterType::class)],
            'name' => 'required|string|max:255',
            'body' => 'required|string',
            'version' => 'sometimes|string|max:50',
            'is_active' => 'sometimes|boolean',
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
            'letter_type' => 'Jenis Surat',
            'name' => 'Nama',
            'body' => 'Isi Surat',
            'version' => 'Versi',
            'is_active' => 'Status Aktif',
        ];
    }
}
