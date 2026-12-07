<?php

namespace App\Livewire\Completion;

use App\Actions\Completion\SaveCompletionDraftAction;
use App\Actions\Completion\SubmitCompletionAction;
use App\Http\Requests\Completion\SubmitActivityCompletionRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\ActivityCompletion;
use App\Models\ActivityCompletionDocument;
use App\Models\Application;
use App\Models\Master\HospitalUnit;
use App\Models\Master\ServiceRequirement;
use App\Services\Completion\ActivityCompletionService;
use App\Support\Enums\CollectionType;
use App\Support\Enums\CompletionStatus;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Konfirmasi Selesai Kegiatan')]
class ConfirmForm extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public const STATEMENT = 'Saya menyatakan bahwa kegiatan penelitian/pengambilan data telah selesai dilaksanakan sesuai dengan izin yang diberikan.';

    public string $applicationId;

    public string $title = 'Konfirmasi Selesai Kegiatan';

    public string $description = 'Lengkapi data pelaksanaan dan unggah dokumen pasca kegiatan.';

    public string $start_date = '';

    public string $end_date = '';

    public string $activity_title = '';

    /** @var list<string> */
    public array $hospital_unit_ids = [];

    public string $data_types = '';

    public string $implementation_notes = '';

    public bool $statement_agreed = false;

    /** @var array<string, mixed> keyed by service_requirement_id */
    public array $uploads = [];

    public function mount(string $application, ActivityCompletionService $service): void
    {
        Gate::authorize('create', ActivityCompletion::class);

        $user = Auth::user();

        try {
            $record = $service->findForApplicant($application, $user);
        } catch (AuthorizationException) {
            abort(403, 'Anda tidak memiliki akses ke permohonan ini.');
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first() ?: 'Surat izin belum diterbitkan.');
            $this->redirect(route('completion.mine'), navigate: true);

            return;
        }

        if (! $record->activityCompletion && ! $user->can('submit', [ActivityCompletion::class, $record])) {
            $this->toastError('Konfirmasi selesai kegiatan belum dapat diajukan untuk permohonan ini.');
            $this->redirect(route('completion.mine'), navigate: true);

            return;
        }

        $this->applicationId = $record->id;
        $this->title = 'Konfirmasi Selesai — '.$record->displayNumber();
        $this->fillFromRecord($record);
    }

    public function render(ActivityCompletionService $service)
    {
        $application = $service->findForApplicant($this->applicationId, Auth::user());
        $completion = $application->activityCompletion;
        $requirements = $service->requirementsFor($application);
        $currentDocuments = $completion?->documents->where('is_current', true)->keyBy('service_requirement_id') ?? collect();

        $editable = $this->isEditable($application);
        $isRevision = (bool) $completion?->isRevision();

        $checklist = $requirements->map(function (ServiceRequirement $requirement) use ($completion, $currentDocuments, $editable, $isRevision) {
            /** @var ActivityCompletionDocument|null $document */
            $document = $currentDocuments->get($requirement->id);
            $flagged = $document && ($document->needsRevision() || $document->isRejected());

            return [
                'requirement' => $requirement,
                'document' => $document,
                'flagged' => $flagged,
                'uploadable' => $editable && (! $isRevision || $flagged),
                'removable' => $editable && $document && $completion?->status === CompletionStatus::Draft,
                'history' => $completion?->documents
                    ->where('service_requirement_id', $requirement->id)
                    ->where('is_current', false)
                    ->values() ?? collect(),
            ];
        });

        return view('livewire.completion.confirm-form', [
            'application' => $application,
            'completion' => $completion,
            'checklist' => $checklist,
            'editable' => $editable,
            'isRevision' => $isRevision,
            'canEditData' => $editable && (! $isRevision || (bool) $completion?->data_revision_required),
            'isData' => $application->isDataCollection(),
            'collectionTypeLabel' => CollectionType::labelFor(
                $application->form_data['collection_type'] ?? null,
                $application->form_data['collection_type_other'] ?? null,
            ),
            'hospitalUnits' => HospitalUnit::query()->active()->orderBy('sort_order')->get(['id', 'name', 'code']),
            'statement' => self::STATEMENT,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function updatedUploads(mixed $value, string $key): void
    {
        $requirement = ServiceRequirement::query()->find($key);

        if (! $requirement || ! $value) {
            return;
        }

        $mimes = collect(explode(',', (string) $requirement->allowed_mimes))
            ->map(fn ($mime) => trim(strtolower($mime)))
            ->filter()
            ->implode(',');

        $rules = array_filter(['file', $mimes !== '' ? 'mimes:'.$mimes : null, $requirement->max_size_kb ? 'max:'.$requirement->max_size_kb : null]);

        $this->validate(['uploads.'.$key => $rules], [
            'uploads.'.$key.'.file' => 'File "'.$requirement->name.'" tidak valid.',
            'uploads.'.$key.'.mimes' => 'Format file "'.$requirement->name.'" tidak sesuai. Diizinkan: '.$mimes.'.',
            'uploads.'.$key.'.max' => 'Ukuran file "'.$requirement->name.'" melebihi batas '.$requirement->max_size_kb.' KB.',
        ]);
    }

    public function clearUpload(string $requirementId): void
    {
        unset($this->uploads[$requirementId]);
        $this->resetValidation('uploads.'.$requirementId);
    }

    public function saveDraft(SaveCompletionDraftAction $action): void
    {
        $this->persist($action, SubmitActivityCompletionRequest::MODE_DRAFT);
    }

    public function submit(SubmitCompletionAction $action): void
    {
        $this->persist($action, SubmitActivityCompletionRequest::MODE_SUBMIT);
    }

    public function removeDocument(string $documentId, ActivityCompletionService $service): void
    {
        try {
            $application = $service->removeDraftDocument($this->applicationId, $documentId);
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first() ?: 'Dokumen tidak dapat dihapus.');

            return;
        }

        $this->fillFromRecord($application);
        $this->toastSuccess('Dokumen dihapus dari draft.');
    }

    public function download(string $documentId, ActivityCompletionService $service): ?StreamedResponse
    {
        $application = $service->findForApplicant($this->applicationId, Auth::user());
        /** @var ActivityCompletionDocument|null $document */
        $document = $application->activityCompletion?->documents->firstWhere('id', $documentId);
        $disk = Storage::disk(config('diklat.completion.disk', 'public'));

        if (! $document || ! $document->file_path || ! $disk->exists($document->file_path)) {
            $this->toastError('File dokumen tidak ditemukan.');

            return null;
        }

        return $disk->download($document->file_path, $document->original_name);
    }

    protected function persist(SaveCompletionDraftAction|SubmitCompletionAction $action, string $mode): void
    {
        $service = app(ActivityCompletionService::class);
        $application = $service->findForApplicant($this->applicationId, Auth::user());

        if (! $this->isEditable($application)) {
            $this->toastError('Konfirmasi tidak dapat diubah pada status saat ini.');

            return;
        }

        Gate::authorize('submit', [ActivityCompletion::class, $application]);

        $validated = $this->validateFormRequest(SubmitActivityCompletionRequest::class, [
            'mode' => $mode,
            'activity_type' => $application->isDataCollection()
                ? SubmitActivityCompletionRequest::TYPE_DATA
                : SubmitActivityCompletionRequest::TYPE_RESEARCH,
            'start_date' => $this->start_date ?: null,
            'end_date' => $this->end_date ?: null,
            'title' => $this->activity_title ?: null,
            'hospital_unit_ids' => array_values($this->hospital_unit_ids),
            'data_types' => $this->data_types ?: null,
            'implementation_notes' => $this->implementation_notes ?: null,
            'statement_agreed' => $this->statement_agreed,
        ]);

        try {
            $record = $action->execute($this->applicationId, $validated, array_filter($this->uploads));
        } catch (ValidationException $e) {
            throw $this->remapErrors($e);
        }

        $this->uploads = [];

        if ($mode === SubmitActivityCompletionRequest::MODE_SUBMIT) {
            $this->toastSuccess('Konfirmasi selesai kegiatan berhasil dikirim dan menunggu verifikasi.');
            $this->redirect(route('completion.mine'), navigate: true);

            return;
        }

        $this->fillFromRecord($record);
        $this->toastSuccess('Draft konfirmasi berhasil disimpan.');
    }

    protected function remapErrors(ValidationException $e): ValidationException
    {
        $messages = [];
        $general = [];

        foreach ($e->errors() as $key => $errors) {
            if (str_starts_with($key, 'files.')) {
                $messages['uploads.'.substr($key, 6)] = $errors;
            } elseif (str_starts_with($key, 'data.') || in_array($key, ['status', 'document'], true)) {
                $general = array_merge($general, $errors);
            } else {
                $messages[$key] = $errors;
            }
        }

        if ($general !== []) {
            $messages['general'] = $general;
            $this->toastError($general[0]);
        }

        return ValidationException::withMessages($messages);
    }

    protected function isEditable(Application $application): bool
    {
        $completion = $application->activityCompletion;

        return $application->canConfirmCompletion()
            && (! $completion || $completion->isEditableByApplicant());
    }

    protected function fillFromRecord(Application $application): void
    {
        $completion = $application->activityCompletion;

        $this->start_date = $completion?->start_date?->toDateString()
            ?? $this->permitDate($application->start_date);
        $this->end_date = $completion?->end_date?->toDateString()
            ?? $this->permitDate($application->end_date);
        $this->activity_title = (string) ($completion?->title ?? ($application->isResearch() ? $application->title : ''));
        $this->hospital_unit_ids = $completion
            ? $completion->hospitalUnits->pluck('id')->map(fn ($id) => (string) $id)->all()
            : $application->hospitalUnits->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->data_types = (string) ($completion?->data_types ?? '');
        $this->implementation_notes = (string) ($completion?->implementation_notes ?? '');
        $this->statement_agreed = (bool) $completion?->statement_agreed;
    }

    /**
     * Default tanggal dari periode surat izin, dibatasi maksimal hari ini.
     */
    protected function permitDate(?CarbonInterface $date): string
    {
        if (! $date) {
            return '';
        }

        return $date->greaterThan(today()) ? today()->toDateString() : $date->toDateString();
    }
}
