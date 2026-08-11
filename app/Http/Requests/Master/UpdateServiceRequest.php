<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('services', 'code')->ignore($this->input('id'))],
            'description' => 'nullable|string',
            'sla_days' => 'sometimes|required|integer|min:1',
            'is_active' => 'sometimes|boolean',
            'icon' => 'nullable|string|max:255',
            'badge_color' => 'nullable|string|max:255',
            'sort_order' => 'sometimes|integer|min:0',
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
            'name' => 'Nama',
            'code' => 'Kode',
            'description' => 'Deskripsi',
            'sla_days' => 'SLA (hari)',
            'is_active' => 'Status Aktif',
            'icon' => 'Ikon',
            'badge_color' => 'Warna Badge',
            'sort_order' => 'Urutan',
        ];
    }
}
