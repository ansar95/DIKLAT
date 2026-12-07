<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\MagangKehadiranStatus;
use Illuminate\Validation\Rule;

class RecordMagangKehadiranRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_map(fn (MagangKehadiranStatus $status) => $status->value, MagangKehadiranStatus::decisions()))],
            'attended_at' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib dipilih.',
            'in' => ':attribute tidak valid.',
            'date_format' => 'Format :attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'Kehadiran',
            'attended_at' => 'Jam hadir',
            'notes' => 'Catatan',
        ];
    }
}
