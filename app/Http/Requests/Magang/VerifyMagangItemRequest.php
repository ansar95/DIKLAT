<?php

namespace App\Http\Requests\Magang;

use App\Actions\Magang\VerifyMagangItemAction;
use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use Illuminate\Validation\Rule;

class VerifyMagangItemRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $isData = $this->input('target') === VerifyMagangItemAction::TARGET_DATA;

        $statuses = $isData
            ? [MagangDataStatus::Approved->value, MagangDataStatus::RevisionRequired->value]
            : array_map(fn (MagangDokumenStatus $status) => $status->value, MagangDokumenStatus::decisions());

        return [
            'target' => ['required', Rule::in([VerifyMagangItemAction::TARGET_DATA, VerifyMagangItemAction::TARGET_DOCUMENT])],
            'status' => ['required', Rule::in($statuses)],
            'notes' => [
                Rule::requiredIf(fn () => in_array($this->input('status'), [
                    MagangDokumenStatus::RevisionRequired->value,
                    MagangDokumenStatus::Rejected->value,
                ], true)),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'notes.required' => 'Catatan verifikasi wajib diisi untuk status Perlu Revisi atau Ditolak.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'target' => 'Item verifikasi',
            'status' => 'Status verifikasi',
            'notes' => 'Catatan verifikasi',
        ];
    }
}
