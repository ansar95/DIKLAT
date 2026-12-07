<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\MagangAssessmentMethod;
use Illuminate\Validation\Rule;

/**
 * Validasi bentuk input. Kewajiban nilai/predikat/catatan per metode dan kesiapan peserta divalidasi di service.
 */
class SaveMagangPenilaianAkhirRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $min = (float) config('diklat.magang.final_assessment.score_min', 0);
        $max = (float) config('diklat.magang.final_assessment.score_max', 100);

        return [
            'method' => ['required', Rule::enum(MagangAssessmentMethod::class)],
            'final_score' => ['nullable', 'numeric', 'min:'.$min, 'max:'.$max],
            'predikat_id' => ['nullable', 'uuid', Rule::exists('magang_predikat', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'final_notes' => ['nullable', 'string', 'max:5000'],
            'follow_up_summary' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'final_score.min' => ':attribute minimal :min.',
            'final_score.max' => ':attribute maksimal :max.',
            'predikat_id.uuid' => 'Predikat tidak valid.',
            'predikat_id.exists' => 'Predikat tidak ditemukan atau sudah nonaktif.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'method' => 'Metode penilaian',
            'final_score' => 'Nilai akhir',
            'predikat_id' => 'Predikat',
            'final_notes' => 'Catatan penilaian akhir',
            'follow_up_summary' => 'Ringkasan tindak lanjut',
        ];
    }
}
