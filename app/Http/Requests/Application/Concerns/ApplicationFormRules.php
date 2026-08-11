<?php

namespace App\Http\Requests\Application\Concerns;

use App\Support\Enums\ApplicationType;
use App\Support\Enums\CollectionType;
use App\Support\Enums\ParticipantMode;
use Illuminate\Validation\Rule;

trait ApplicationFormRules
{
    /**
     * @return array<string, mixed>
     */
    protected function baseRules(bool $forSubmit = false): array
    {
        $required = $forSubmit ? 'required' : 'nullable';

        return [
            'applicant_id' => [$forSubmit ? 'required' : 'required', 'uuid', 'exists:applicants,id'],
            'service_id' => ['required', 'uuid', 'exists:services,id'],
            'type' => ['required', Rule::enum(ApplicationType::class)],
            'title' => [$forSubmit ? 'required' : 'required', 'string', 'max:500'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'hospital_unit_ids' => ['nullable', 'array'],
            'hospital_unit_ids.*' => ['uuid', 'exists:hospital_units,id'],
            'form_data' => ['nullable', 'array'],
            'members' => ['nullable', 'array'],
            'members.*.name' => ['nullable', 'string', 'max:255'],
            'members.*.nim' => ['nullable', 'string', 'max:50'],
            'members.*.study_program_id' => ['nullable', 'uuid', 'exists:study_programs,id'],
            'members.*.major_id' => ['nullable', 'uuid', 'exists:majors,id'],
            'members.*.email' => ['nullable', 'email', 'max:255'],
            'members.*.phone' => ['nullable', 'string', 'max:30'],
            'members.*.is_leader' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function typeSpecificRules(string $type, bool $forSubmit = false): array
    {
        $required = $forSubmit ? 'required' : 'nullable';

        if ($type === ApplicationType::ResearchPermit->value) {
            return [
                'start_date' => [$required, 'date'],
                'end_date' => [$required, 'date', 'after_or_equal:start_date'],
                'hospital_unit_ids' => [$forSubmit ? 'required' : 'nullable', 'array', $forSubmit ? 'min:1' : 'nullable'],
                'hospital_unit_ids.*' => ['uuid', 'exists:hospital_units,id'],
                'form_data.background' => [$required, 'string'],
                'form_data.lead_researcher_name' => [$required, 'string', 'max:255'],
                'form_data.collection_type' => [$required, Rule::enum(CollectionType::class)],
                'form_data.collection_type_other' => [
                    Rule::requiredIf(fn () => $this->input('form_data.collection_type') === CollectionType::Other->value),
                    'nullable',
                    'string',
                    'max:255',
                ],
                'form_data.research_type_id' => ['nullable', 'uuid', 'exists:research_types,id'],
                'form_data.objectives' => ['nullable', 'string'],
                'form_data.benefits' => ['nullable', 'string'],
                'form_data.method' => ['nullable', 'string'],
                'form_data.location' => ['nullable', 'string', 'max:255'],
                'form_data.researcher_count' => ['nullable', 'integer', 'min:1'],
            ];
        }

        if ($type === ApplicationType::DataCollectionPermit->value) {
            $rules = [
                'start_date' => [$required, 'date'],
                'end_date' => [$required, 'date', 'after_or_equal:start_date'],
                'hospital_unit_ids' => [$forSubmit ? 'required' : 'nullable', 'array', $forSubmit ? 'min:1' : 'nullable'],
                'hospital_unit_ids.*' => ['uuid', 'exists:hospital_units,id'],
                'form_data.purpose' => [$required, 'string'],
                'form_data.collection_type' => [$required, Rule::enum(CollectionType::class)],
                'form_data.collection_type_other' => [
                    Rule::requiredIf(fn () => $this->input('form_data.collection_type') === CollectionType::Other->value),
                    'nullable',
                    'string',
                    'max:255',
                ],
                'form_data.participant_mode' => [$required, Rule::enum(ParticipantMode::class)],
                'form_data.member_count' => [$required, 'integer', 'min:1'],
                'form_data.location' => [$required, 'string', 'max:255'],
                'form_data.notes' => ['nullable', 'string'],
            ];

            $mode = $this->input('form_data.participant_mode');
            if ($mode === ParticipantMode::Group->value && $forSubmit) {
                $rules['members'] = ['required', 'array', 'min:1'];
                $rules['members.*.name'] = ['required', 'string', 'max:255'];
            }

            return $rules;
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    protected function sharedMessages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute harus sama atau setelah tanggal mulai.',
            'array' => ':attribute harus berupa daftar.',
            'min' => ':attribute minimal :min.',
            'integer' => ':attribute harus berupa angka.',
            'email' => ':attribute harus berupa email yang valid.',
            'enum' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function sharedAttributes(): array
    {
        return [
            'applicant_id' => 'Pemohon',
            'service_id' => 'Jenis layanan',
            'type' => 'Jenis layanan',
            'title' => 'Judul / tujuan',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal selesai',
            'hospital_unit_ids' => 'Unit tujuan',
            'hospital_unit_ids.*' => 'Unit tujuan',
            'form_data.research_type_id' => 'Jenis penelitian',
            'form_data.background' => 'Latar belakang',
            'form_data.objectives' => 'Tujuan penelitian',
            'form_data.benefits' => 'Manfaat penelitian',
            'form_data.method' => 'Metode penelitian',
            'form_data.location' => 'Lokasi',
            'form_data.researcher_count' => 'Jumlah peneliti',
            'form_data.lead_researcher_name' => 'Ketua peneliti',
            'form_data.purpose' => 'Tujuan pengambilan data',
            'form_data.collection_type' => 'Jenis pengambilan data',
            'form_data.collection_type_other' => 'Jenis lainnya',
            'form_data.participant_mode' => 'Individu atau kelompok',
            'form_data.member_count' => 'Jumlah anggota',
            'form_data.notes' => 'Keterangan',
            'members' => 'Anggota',
            'members.*.name' => 'Nama anggota',
            'members.*.nim' => 'NIM',
            'members.*.email' => 'Email anggota',
            'members.*.phone' => 'Nomor HP anggota',
        ];
    }
}
