<?php

namespace App\Livewire\Magang\Peserta;

use App\Actions\Magang\SubmitMagangRevisionAction;
use App\Http\Requests\Magang\SubmitMagangRevisionRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Services\Magang\MagangVerificationService;
use App\Support\Enums\Gender;
use App\Support\Enums\MagangPesertaStatus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Perbaikan Pendaftaran Magang')]
class Revision extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    protected const FIELDS = [
        'full_name', 'nim', 'birth_place', 'birth_date', 'gender', 'address',
        'phone', 'email', 'education_level_id', 'study_program_id', 'major_id',
    ];

    public string $title = 'Perbaikan Pendaftaran';

    public string $pesertaId;

    /** @var array<string, string> */
    public array $form = [];

    /** @var array<string, mixed> */
    public array $documents = [];

    public function mount(string $peserta, MagangVerificationService $service): void
    {
        $record = $service->find($peserta);
        Gate::authorize('update', $record);

        $this->pesertaId = $record->id;

        foreach (self::FIELDS as $field) {
            $value = $record->getAttribute($field);
            $this->form[$field] = match (true) {
                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                $value instanceof \BackedEnum => (string) $value->value,
                default => (string) $value,
            };
        }
    }

    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'study_program_id') {
            $this->form['major_id'] = '';
        }
    }

    public function updatedDocuments(mixed $value, string $requirementId): void
    {
        $errorKey = "documents.{$requirementId}";
        $this->resetErrorBag($errorKey);

        $service = app(MagangVerificationService::class);
        $record = $service->find($this->pesertaId);
        $item = $service->checklist($record)->first(fn ($row) => $row['requirement']->id === $requirementId);

        if (! $item || ! $record->canReplaceDocument($item['document'])) {
            unset($this->documents[$requirementId]);
            $this->addError($errorKey, 'Dokumen ini tidak diminta untuk diunggah ulang.');

            return;
        }

        $requirement = $item['requirement'];
        $rules = ['file'];
        $mimes = collect(explode(',', (string) $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter()->implode(',');

        if ($mimes !== '') {
            $rules[] = 'mimes:'.$mimes;
        }

        if ((int) $requirement->max_size_kb > 0) {
            $rules[] = 'max:'.(int) $requirement->max_size_kb;
        }

        $validator = Validator::make(['file' => $value], ['file' => $rules], [
            'file.file' => 'File tidak valid.',
            'file.mimes' => '"'.$requirement->name.'" harus berformat: :values.',
            'file.max' => '"'.$requirement->name.'" maksimal :max KB.',
        ]);

        if ($validator->fails()) {
            unset($this->documents[$requirementId]);
            $this->addError($errorKey, $validator->errors()->first('file'));
        }
    }

    public function clearDocument(string $requirementId): void
    {
        unset($this->documents[$requirementId]);
        $this->resetErrorBag("documents.{$requirementId}");
    }

    public function submit(SubmitMagangRevisionAction $action): void
    {
        $record = MagangPeserta::query()->findOrFail($this->pesertaId);
        Gate::authorize('submitRevision', $record);

        $this->resetValidation();
        $editData = $record->canEditData();

        $validated = $this->validateFormRequest(SubmitMagangRevisionRequest::class, [
            'edit_data' => $editData,
            'data' => array_map(fn ($value) => $value === '' ? null : $value, $this->form),
            'documents' => array_filter($this->documents),
        ]);

        $action->execute($this->pesertaId, $editData ? ($validated['data'] ?? []) : null, array_filter($this->documents));

        $this->documents = [];
        $this->toastSuccess('Perbaikan dikirim. Status pendaftaran kembali Menunggu Verifikasi.');
        $this->redirect(route('magang.peserta.show', $this->pesertaId), navigate: true);
    }

    public function render(MagangVerificationService $service)
    {
        $record = $service->find($this->pesertaId);
        $checklist = $service->checklist($record);
        $isRevision = $record->status === MagangPesertaStatus::RevisionRequired;
        $campusId = $record->suratMasuk?->campus_id;

        return view('livewire.magang.peserta.revision', [
            'record' => $record,
            'isRevision' => $isRevision,
            'editData' => $isRevision && $record->canEditData(),
            'checklist' => $checklist,
            'revisionItems' => $service->revisionItems($record, $checklist),
            'educationLevels' => EducationLevel::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'studyPrograms' => $campusId
                ? StudyProgram::query()->where('campus_id', $campusId)->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'majors' => filled($this->form['study_program_id'] ?? null)
                ? Major::query()->where('study_program_id', $this->form['study_program_id'])->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'genders' => Gender::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
