<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

/**
 * Validasi bentuk input. Validasi nilai per aspek (tipe, rentang, wajib) dilakukan service terhadap snapshot aspek lembar.
 */
class SaveMagangPemantauanEntryRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'monitoring_date' => ['required', 'date_format:Y-m-d'],
            'values' => ['array'],
            'values.*' => ['nullable', 'string', 'max:2000'],
            'value_notes' => ['array'],
            'value_notes.*' => ['nullable', 'string', 'max:1000'],
            'result_notes' => ['nullable', 'string', 'max:5000'],
            'needs_follow_up' => ['boolean'],
            'follow_up' => ['nullable', 'required_if_accepted:needs_follow_up', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'monitoring_date.required' => 'Tanggal pemantauan wajib diisi.',
            'date_format' => 'Format :attribute tidak valid.',
            'follow_up.required_if_accepted' => 'Tindak lanjut wajib diisi karena monitoring ditandai perlu tindak lanjut.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'monitoring_date' => 'Tanggal pemantauan',
            'values.*' => 'Nilai aspek',
            'value_notes.*' => 'Catatan aspek',
            'result_notes' => 'Catatan hasil monitoring',
            'follow_up' => 'Tindak lanjut',
            'needs_follow_up' => 'Perlu tindak lanjut',
        ];
    }
}
