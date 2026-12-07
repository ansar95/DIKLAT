<?php

namespace App\Http\Requests\Completion;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class SubmitActivityCompletionRequest extends BaseFormRequest
{
    public const MODE_DRAFT = 'draft';

    public const MODE_SUBMIT = 'submit';

    public const TYPE_RESEARCH = 'research';

    public const TYPE_DATA = 'data';

    public function rules(): array
    {
        $submitting = $this->input('mode') === self::MODE_SUBMIT;
        $isData = $this->input('activity_type') === self::TYPE_DATA;
        $presence = $submitting ? 'required' : 'nullable';

        return [
            'mode' => ['required', Rule::in([self::MODE_DRAFT, self::MODE_SUBMIT])],
            'activity_type' => ['required', Rule::in([self::TYPE_RESEARCH, self::TYPE_DATA])],
            'start_date' => [$presence, 'date', 'before_or_equal:today'],
            'end_date' => array_values(array_filter([
                $presence,
                'date',
                'before_or_equal:today',
                filled($this->input('start_date')) ? 'after_or_equal:start_date' : null,
            ])),
            'title' => [$submitting && ! $isData ? 'required' : 'nullable', 'string', 'max:500'],
            'hospital_unit_ids' => [$submitting ? 'required' : 'nullable', 'array', $submitting ? 'min:1' : 'min:0'],
            'hospital_unit_ids.*' => ['uuid', 'exists:hospital_units,id'],
            'data_types' => [$submitting && $isData ? 'required' : 'nullable', 'string', 'max:2000'],
            'implementation_notes' => [$presence, 'string', 'max:5000'],
            'statement_agreed' => $submitting ? ['accepted'] : ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => ':attribute tidak boleh melebihi tanggal hari ini.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'hospital_unit_ids.required' => 'Pilih minimal satu Unit/Instalasi.',
            'hospital_unit_ids.min' => 'Pilih minimal satu Unit/Instalasi.',
            'exists' => ':attribute tidak ditemukan.',
            'uuid' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang (maksimal :max karakter).',
            'statement_agreed.accepted' => 'Anda wajib menyetujui pernyataan penyelesaian kegiatan.',
            'in' => ':attribute tidak valid.',
        ];
    }

    public function attributes(): array
    {
        $isData = $this->input('activity_type') === self::TYPE_DATA;

        return [
            'start_date' => $isData ? 'Tanggal Mulai Pengambilan Data' : 'Tanggal Mulai Pelaksanaan',
            'end_date' => $isData ? 'Tanggal Selesai Pengambilan Data' : 'Tanggal Selesai Pelaksanaan',
            'title' => 'Judul Penelitian',
            'hospital_unit_ids' => 'Unit/Instalasi',
            'hospital_unit_ids.*' => 'Unit/Instalasi',
            'data_types' => 'Jenis Data yang Diambil',
            'implementation_notes' => 'Keterangan Pelaksanaan',
            'statement_agreed' => 'Pernyataan Penyelesaian',
        ];
    }
}
