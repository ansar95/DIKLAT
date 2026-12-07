<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\RequirementCategory;
use Illuminate\Validation\Rule;

class UpdateServiceRequirementRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'service_id' => ['sometimes', Rule::requiredIf(fn () => $this->requiresService()), 'nullable', 'uuid', 'exists:services,id'],
            'category' => ['sometimes', 'required', Rule::enum(RequirementCategory::class)],
            'name' => 'sometimes|required|string|max:255',
            'is_required' => 'sometimes|boolean',
            'allowed_mimes' => 'sometimes|required|string|max:255',
            'max_size_kb' => 'sometimes|required|integer|min:1',
            'notes' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0',
            'code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('service_requirements', 'code')->where(fn ($query) => $this->requiresService()
                ? $query->where('service_id', $this->input('service_id'))
                : $query->whereNull('service_id')->where('category', RequirementCategory::Internship->value))->ignore($this->input('id'))],
        ];
    }

    protected function requiresService(): bool
    {
        return RequirementCategory::tryFrom((string) $this->input('category'))?->requiresService() ?? true;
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
            'category' => 'Kategori',
            'name' => 'Nama',
            'code' => 'Kode',
            'is_required' => 'Wajib',
            'allowed_mimes' => 'Tipe File Diizinkan',
            'max_size_kb' => 'Ukuran Maksimum (KB)',
            'notes' => 'Catatan',
            'is_active' => 'Status Aktif',
            'sort_order' => 'Urutan',
        ];
    }
}
