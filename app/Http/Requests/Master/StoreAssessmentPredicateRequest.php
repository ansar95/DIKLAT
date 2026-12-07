<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

/**
 * Rentang nilai opsional (keduanya kosong atau keduanya terisi). Tumpang tindih rentang antar predikat aktif
 * divalidasi di AssessmentPredicateService.
 */
class StoreAssessmentPredicateRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $min = (float) config('diklat.magang.final_assessment.score_min', 0);
        $max = (float) config('diklat.magang.final_assessment.score_max', 100);

        return [
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9+\-]+$/', Rule::unique('magang_predikat', 'code')->ignore($this->input('id'))->whereNull('deleted_at')],
            'name' => 'required|string|max:100',
            'min_score' => ['nullable', 'required_with:max_score', 'numeric', 'min:'.$min, 'max:'.$max],
            'max_score' => ['nullable', 'required_with:min_score', 'numeric', 'gte:min_score', 'min:'.$min, 'max:'.$max],
            'description' => 'nullable|string|max:1000',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'code.regex' => 'Kode hanya boleh berisi huruf kapital, angka, tanda + atau - (contoh: B+).',
            'required_with' => ':attribute wajib diisi bila rentang nilai digunakan.',
            'max_score.gte' => 'Nilai maksimum tidak boleh lebih kecil dari nilai minimum.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa angka bulat.',
            'boolean' => ':attribute harus berupa true atau false.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'Kode',
            'name' => 'Nama',
            'min_score' => 'Nilai Minimum',
            'max_score' => 'Nilai Maksimum',
            'description' => 'Keterangan',
            'is_active' => 'Status Aktif',
            'sort_order' => 'Urutan',
        ];
    }
}
