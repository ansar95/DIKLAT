<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class SaveMagangOrientasiRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'change_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date_format' => 'Format :attribute tidak valid.',
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'date' => 'Tanggal',
            'start_time' => 'Waktu mulai',
            'end_time' => 'Waktu selesai',
            'location' => 'Lokasi',
            'title' => 'Judul orientasi',
            'notes' => 'Catatan',
            'change_note' => 'Keterangan perubahan',
        ];
    }
}
