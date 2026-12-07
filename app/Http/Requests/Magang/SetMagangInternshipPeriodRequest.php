<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class SetMagangInternshipPeriodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'peserta_ids' => ['required', 'array', 'min:1'],
            'peserta_ids.*' => ['uuid'],
            'internship_start_date' => ['required', 'date_format:Y-m-d'],
            'internship_end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:internship_start_date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date_format' => 'Format :attribute tidak valid.',
            'internship_end_date.after_or_equal' => 'Tanggal selesai magang tidak boleh sebelum tanggal mulai.',
            'peserta_ids.required' => 'Pilih minimal satu peserta.',
            'peserta_ids.min' => 'Pilih minimal satu peserta.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'internship_start_date' => 'Tanggal mulai magang',
            'internship_end_date' => 'Tanggal selesai magang',
            'note' => 'Catatan',
        ];
    }
}
