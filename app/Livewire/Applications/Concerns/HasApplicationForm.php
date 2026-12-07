<?php

namespace App\Livewire\Applications\Concerns;

use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\Master\HospitalUnit;
use App\Models\Master\Major;
use App\Models\Master\ResearchType;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\CollectionType;
use App\Support\Enums\ParticipantMode;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;

trait HasApplicationForm
{
    use ValidatesWithFormRequest;
    use WithFileUploads;

    public int $step = 1;

    public bool $skipApplicantStep = false;

    public string $applicant_id = '';

    public string $service_id = '';

    public string $type = '';

    public string $application_title = '';

    public string $start_date = '';

    public string $end_date = '';

    /** @var list<string> */
    public array $hospital_unit_ids = [];

    // Research fields
    public string $research_type_id = '';

    public string $background = '';

    public string $objectives = '';

    public string $benefits = '';

    public string $method = '';

    public string $location = '';

    public int $researcher_count = 1;

    public string $lead_researcher_name = '';

    // Data collection fields
    public string $purpose = '';

    public string $collection_type = '';

    public string $collection_type_other = '';

    public string $participant_mode = '';

    public int $member_count = 1;

    public string $notes = '';

    /** @var list<array<string, mixed>> */
    public array $members = [];

    /** @var array<string, mixed> */
    public array $uploads = [];

    /** @var array<string, string> */
    public array $documentNumbers = [];

    /** @var array<string, array<string, mixed>> */
    public array $existingDocuments = [];

    public function updatedServiceId(string $value): void
    {
        $service = Service::query()->find($value);
        if (! $service) {
            $this->type = '';

            return;
        }

        $this->type = ApplicationType::fromServiceCode((string) $service->code)?->value ?? '';
        $this->uploads = [];
        $this->documentNumbers = [];
        $this->existingDocuments = [];
        $this->resetTypeFields();
    }

    public function updatedApplicantId(string $value): void
    {
        $applicant = Applicant::query()->find($value);
        if (! $applicant) {
            return;
        }

        if ($this->type === ApplicationType::ResearchPermit->value && blank($this->lead_researcher_name)) {
            $this->lead_researcher_name = $applicant->full_name;
        }
    }

    public function updatedParticipantMode(string $value): void
    {
        if ($value === ParticipantMode::Group->value && $this->members === []) {
            $this->addMember();
        }
    }

    public function addMember(bool $isLeader = false): void
    {
        $this->members[] = [
            'name' => '',
            'nim' => '',
            'study_program_id' => '',
            'major_id' => '',
            'email' => '',
            'phone' => '',
            'is_leader' => $isLeader,
        ];
    }

    public function removeMember(int $index): void
    {
        unset($this->members[$index]);
        $this->members = array_values($this->members);
    }

    public function clearUpload(string $requirementId): void
    {
        unset($this->uploads[$requirementId]);
    }

    public function updatedUploads($value, string $key): void
    {
        // Keep paired document number when selecting a new file.
        if (! array_key_exists($key, $this->documentNumbers)) {
            $this->documentNumbers[$key] = '';
        }
    }

    public function nextStep(): void
    {
        $this->validateStep($this->step);
        $this->step = min(4, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max($this->firstStep(), $this->step - 1);
    }

    public function goToStep(int $step): void
    {
        $min = $this->firstStep();

        if ($step < $min || $step > 4) {
            return;
        }

        if ($step > $this->step) {
            for ($i = $this->step; $i < $step; $i++) {
                $this->validateStep($i);
            }
        }

        $this->step = $step;
    }

    protected function firstStep(): int
    {
        return $this->skipApplicantStep ? 2 : 1;
    }

    protected function validateStep(int $step): void
    {
        if ($step === 1) {
            if ($this->skipApplicantStep && filled($this->applicant_id)) {
                return;
            }

            $this->validate([
                'applicant_id' => ['required', 'uuid', 'exists:applicants,id'],
            ], [
                'required' => ':attribute wajib diisi.',
                'exists' => ':attribute tidak ditemukan.',
            ], [
                'applicant_id' => 'Pemohon',
            ]);
        }

        if ($step === 2) {
            $this->validate([
                'service_id' => ['required', 'uuid', 'exists:services,id'],
                'type' => ['required'],
            ], [
                'required' => ':attribute wajib diisi.',
                'exists' => ':attribute tidak ditemukan.',
            ], [
                'service_id' => 'Jenis layanan',
                'type' => 'Jenis layanan',
            ]);
        }

        if ($step === 3) {
            if ($this->type === ApplicationType::ResearchPermit->value) {
                $researchRules = [
                    'application_title' => ['required', 'string', 'max:500'],
                    'collection_type' => ['required', Rule::enum(CollectionType::class)],
                    'background' => ['required', 'string'],
                    'lead_researcher_name' => ['required', 'string', 'max:255'],
                    'start_date' => ['required', 'date'],
                    'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                    'hospital_unit_ids' => ['required', 'array', 'min:1'],
                    'hospital_unit_ids.*' => ['uuid', 'exists:hospital_units,id'],
                ];
                $researchAttributes = [
                    'application_title' => 'Judul penelitian',
                    'collection_type' => 'Jenis pengambilan data',
                    'background' => 'Latar belakang',
                    'lead_researcher_name' => 'Ketua peneliti',
                    'start_date' => 'Tanggal mulai penelitian',
                    'end_date' => 'Tanggal selesai penelitian',
                    'hospital_unit_ids' => 'Unit tujuan',
                ];

                if ($this->collection_type === CollectionType::Other->value) {
                    $researchRules['collection_type_other'] = ['required', 'string', 'max:255'];
                    $researchAttributes['collection_type_other'] = 'Jenis lainnya';
                }

                $this->validate($researchRules, [
                    'required' => ':attribute wajib diisi.',
                    'after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
                    'min' => ':attribute minimal :min.',
                    'exists' => ':attribute tidak ditemukan.',
                ], $researchAttributes);

                return;
            }

            $rules = [
                'application_title' => ['required', 'string', 'max:500'],
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'hospital_unit_ids' => ['required', 'array', 'min:1'],
                'hospital_unit_ids.*' => ['uuid', 'exists:hospital_units,id'],
            ];

            $attributes = [
                'application_title' => 'Judul',
                'start_date' => 'Tanggal mulai',
                'end_date' => 'Tanggal selesai',
                'hospital_unit_ids' => 'Unit tujuan',
            ];

            if ($this->type === ApplicationType::DataCollectionPermit->value) {
                $rules = array_merge($rules, [
                    'purpose' => ['required', 'string'],
                    'collection_type' => ['required', Rule::enum(CollectionType::class)],
                    'participant_mode' => ['required'],
                    'member_count' => ['required', 'integer', 'min:1'],
                    'location' => ['required', 'string', 'max:255'],
                ]);
                $attributes = array_merge($attributes, [
                    'purpose' => 'Tujuan pengambilan data',
                    'collection_type' => 'Jenis pengambilan data',
                    'participant_mode' => 'Individu atau kelompok',
                    'member_count' => 'Jumlah anggota',
                    'location' => 'Lokasi pengambilan data',
                ]);

                if ($this->collection_type === CollectionType::Other->value) {
                    $rules['collection_type_other'] = ['required', 'string', 'max:255'];
                    $attributes['collection_type_other'] = 'Jenis lainnya';
                }

                if ($this->participant_mode === ParticipantMode::Group->value) {
                    $rules['members'] = ['required', 'array', 'min:1'];
                    $rules['members.*.name'] = ['required', 'string', 'max:255'];
                    $attributes['members'] = 'Anggota';
                    $attributes['members.*.name'] = 'Nama anggota';
                }
            }

            $this->validate($rules, [
                'required' => ':attribute wajib diisi.',
                'after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
                'min' => ':attribute minimal :min.',
                'exists' => ':attribute tidak ditemukan.',
            ], $attributes);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(bool $submit = false): array
    {
        $collectionTypePayload = [
            'collection_type' => $this->collection_type,
            'collection_type_other' => $this->collection_type === CollectionType::Other->value
                ? $this->collection_type_other
                : null,
        ];

        $formData = $this->type === ApplicationType::ResearchPermit->value
            ? array_merge($collectionTypePayload, [
                'background' => $this->background,
                'lead_researcher_name' => $this->lead_researcher_name,
            ])
            : array_merge($collectionTypePayload, [
                'purpose' => $this->purpose,
                'participant_mode' => $this->participant_mode,
                'member_count' => $this->member_count,
                'location' => $this->location,
                'notes' => $this->notes,
            ]);

        $title = $this->type === ApplicationType::DataCollectionPermit->value
            ? ($this->application_title ?: $this->purpose)
            : $this->application_title;

        $members = collect($this->members)->map(function (array $member): array {
            return [
                'name' => $member['name'] ?? '',
                'nim' => blank($member['nim'] ?? null) ? null : $member['nim'],
                'study_program_id' => blank($member['study_program_id'] ?? null) ? null : $member['study_program_id'],
                'major_id' => blank($member['major_id'] ?? null) ? null : $member['major_id'],
                'email' => blank($member['email'] ?? null) ? null : $member['email'],
                'phone' => blank($member['phone'] ?? null) ? null : $member['phone'],
                'is_leader' => (bool) ($member['is_leader'] ?? false),
            ];
        })->values()->all();

        return [
            'applicant_id' => $this->applicant_id,
            'service_id' => $this->service_id,
            'type' => $this->type,
            'title' => $title,
            'start_date' => $this->start_date ?: null,
            'end_date' => $this->end_date ?: null,
            'hospital_unit_ids' => $this->hospital_unit_ids,
            'form_data' => $this->normalizeFormData($formData),
            'members' => $this->type === ApplicationType::ResearchPermit->value ? [] : $members,
            'submit' => $submit,
        ];
    }

    /**
     * @param  array<string, mixed>  $formData
     * @return array<string, mixed>
     */
    protected function normalizeFormData(array $formData): array
    {
        foreach ($formData as $key => $value) {
            if ($value === '') {
                $formData[$key] = null;
            }
        }

        return $formData;
    }

    /**
     * @return array<string, array{file: mixed, document_number: ?string}>
     */
    protected function documentUploads(): array
    {
        $ids = collect($this->uploads)->keys()
            ->merge(collect($this->documentNumbers)->keys())
            ->merge(collect($this->existingDocuments)->keys())
            ->unique()
            ->filter();

        $payload = [];

        foreach ($ids as $requirementId) {
            $file = $this->uploads[$requirementId] ?? null;
            $number = trim((string) ($this->documentNumbers[$requirementId] ?? ''));

            if (! $file && $number === '' && ! isset($this->existingDocuments[$requirementId])) {
                continue;
            }

            $payload[(string) $requirementId] = [
                'file' => $file,
                'document_number' => $number !== '' ? $number : null,
            ];
        }

        return $payload;
    }

    protected function fillFromApplication(Application $application): void
    {
        $this->applicant_id = $application->applicant_id;
        $this->service_id = $application->service_id;
        $this->type = $application->type?->value ?? '';
        $this->application_title = $application->title;
        $this->start_date = $application->start_date?->format('Y-m-d') ?? '';
        $this->end_date = $application->end_date?->format('Y-m-d') ?? '';
        $this->hospital_unit_ids = $application->hospitalUnits->pluck('id')->map(fn ($id) => (string) $id)->all();

        $data = $application->form_data ?? [];
        $this->research_type_id = (string) ($data['research_type_id'] ?? '');
        $this->background = (string) ($data['background'] ?? '');
        $this->objectives = (string) ($data['objectives'] ?? '');
        $this->benefits = (string) ($data['benefits'] ?? '');
        $this->method = (string) ($data['method'] ?? '');
        $this->location = (string) ($data['location'] ?? '');
        $this->researcher_count = (int) ($data['researcher_count'] ?? 1);
        $this->lead_researcher_name = (string) ($data['lead_researcher_name'] ?? '');
        $this->purpose = (string) ($data['purpose'] ?? '');
        $this->collection_type = (string) ($data['collection_type'] ?? '');
        $this->collection_type_other = (string) ($data['collection_type_other'] ?? '');
        $this->participant_mode = (string) ($data['participant_mode'] ?? '');
        $this->member_count = (int) ($data['member_count'] ?? 1);
        $this->notes = (string) ($data['notes'] ?? '');

        $this->members = $application->members->map(fn ($member) => [
            'name' => $member->name,
            'nim' => $member->nim ?? '',
            'study_program_id' => $member->study_program_id ?? '',
            'major_id' => $member->major_id ?? '',
            'email' => $member->email ?? '',
            'phone' => $member->phone ?? '',
            'is_leader' => (bool) $member->is_leader,
        ])->values()->all();

        $this->existingDocuments = $application->documents->mapWithKeys(fn ($doc) => [
            $doc->service_requirement_id => [
                'id' => $doc->id,
                'name' => $doc->original_name,
                'url' => $doc->url(),
                'mime' => $doc->mime_type,
                'document_number' => $doc->document_number,
            ],
        ])->all();

        $this->documentNumbers = $application->documents->mapWithKeys(fn ($doc) => [
            $doc->service_requirement_id => (string) ($doc->document_number ?? ''),
        ])->all();
    }

    protected function resetTypeFields(): void
    {
        $this->application_title = '';
        $this->research_type_id = '';
        $this->background = '';
        $this->objectives = '';
        $this->benefits = '';
        $this->method = '';
        $this->location = '';
        $this->researcher_count = 1;
        $this->lead_researcher_name = '';
        $this->purpose = '';
        $this->collection_type = '';
        $this->collection_type_other = '';
        $this->participant_mode = '';
        $this->member_count = 1;
        $this->notes = '';
        $this->members = [];
        $this->hospital_unit_ids = [];

        if ($this->applicant_id) {
            $applicant = Applicant::query()->find($this->applicant_id);
            if ($applicant && $this->type === ApplicationType::ResearchPermit->value) {
                $this->lead_researcher_name = $applicant->full_name;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formLookups(): array
    {
        $requirements = collect();
        if ($this->service_id) {
            $requirements = ServiceRequirement::query()
                ->where('service_id', $this->service_id)
                ->forApplication()
                ->active()
                ->orderBy('sort_order')
                ->get();
        }

        $applicantsQuery = Applicant::query()->active()->orderBy('full_name');
        $user = auth()->user();

        if ($user?->isPemohon()) {
            $applicantsQuery->where('user_id', $user->id);
        }

        $steps = $this->skipApplicantStep
            ? ['Jenis Layanan', 'Data Pengajuan', 'Persyaratan']
            : ['Pilih Pemohon', 'Jenis Layanan', 'Data Pengajuan', 'Persyaratan'];

        return [
            'applicants' => $applicantsQuery->get(['id', 'full_name', 'email', 'phone']),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name', 'code', 'description']),
            'hospitalUnits' => HospitalUnit::query()->active()->orderBy('sort_order')->get(['id', 'name', 'code']),
            'researchTypes' => ResearchType::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'studyPrograms' => StudyProgram::query()->active()->orderBy('name')->get(['id', 'name']),
            'majors' => Major::query()->active()->orderBy('name')->get(['id', 'name']),
            'requirements' => $requirements,
            'participantModes' => ParticipantMode::cases(),
            'collectionTypes' => CollectionType::cases(),
            'steps' => $steps,
            'wizardStep' => $this->skipApplicantStep ? max(1, $this->step - 1) : $this->step,
            'skipApplicantStep' => $this->skipApplicantStep,
        ];
    }
}
