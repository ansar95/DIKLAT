<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Validation\Rule;

class StoreMonitoringAspectRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_]+$/', Rule::unique('magang_aspek_pemantauan', 'code')->ignore($this->input('id'))->whereNull('deleted_at')],
            'name' => 'required|string|max:255',
            'assessment_type' => ['required', Rule::enum(MonitoringAssessmentType::class)],
            'options' => ['exclude_unless:assessment_type,'.MonitoringAssessmentType::Choice->value, 'required', 'array', 'min:2', 'max:10'],
            'options.*' => ['exclude_unless:assessment_type,'.MonitoringAssessmentType::Choice->value, 'required', 'string', 'max:100', 'distinct'],
            'min_score' => ['exclude_unless:assessment_type,'.MonitoringAssessmentType::Numeric->value, 'required', 'numeric', 'min:0', 'max:999999'],
            'max_score' => ['exclude_unless:assessment_type,'.MonitoringAssessmentType::Numeric->value, 'required', 'numeric', 'gt:min_score', 'max:999999'],
            'sort_order' => 'sometimes|integer|min:0',
            'is_required' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
            'description' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'code.regex' => 'Kode hanya boleh berisi huruf kapital, angka, dan garis bawah (contoh: KEHADIRAN).',
            'options.min' => 'Tipe Pilihan membutuhkan minimal :min opsi.',
            'options.max' => 'Opsi maksimal :max pilihan.',
            'options.*.distinct' => 'Opsi tidak boleh sama.',
            'max_score.gt' => 'Nilai maksimum harus lebih besar dari nilai minimum.',
            'numeric' => ':attribute harus berupa angka.',
            'boolean' => ':attribute harus berupa true atau false.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'Kode',
            'name' => 'Nama Aspek',
            'assessment_type' => 'Tipe Penilaian',
            'options' => 'Opsi',
            'options.*' => 'Opsi',
            'min_score' => 'Nilai Minimum',
            'max_score' => 'Nilai Maksimum',
            'sort_order' => 'Urutan',
            'is_required' => 'Wajib',
            'is_active' => 'Status Aktif',
            'description' => 'Keterangan',
        ];
    }
}
