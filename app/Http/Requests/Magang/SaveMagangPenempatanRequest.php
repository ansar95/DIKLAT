<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class SaveMagangPenempatanRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'ruangan_id' => ['required', 'uuid'],
            'ci_id' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'change_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date_format' => 'Format :attribute tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'ruangan_id.required' => 'Pilih ruangan penempatan.',
            'ci_id.required' => 'Pilih Clinical Instructor (CI).',
            'uuid' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal selesai',
            'ruangan_id' => 'Ruangan',
            'ci_id' => 'CI',
            'notes' => 'Catatan',
            'change_note' => 'Keterangan perubahan',
        ];
    }
}
