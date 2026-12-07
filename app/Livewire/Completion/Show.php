<?php

namespace App\Livewire\Completion;

use App\Actions\Completion\DecideCompletionAction;
use App\Actions\Completion\VerifyCompletionDocumentAction;
use App\DTOs\Completion\CompletionDecisionData;
use App\Http\Requests\Completion\DecideCompletionRequest;
use App\Http\Requests\Completion\VerifyCompletionDocumentRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\ActivityCompletion;
use App\Models\ActivityCompletionDocument;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Services\Completion\ActivityCompletionService;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Detail Penyelesaian Kegiatan')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $applicationId;

    public string $title = 'Detail Penyelesaian Kegiatan';

    public string $description = 'Periksa data pelaksanaan dan dokumen pasca kegiatan, lalu berikan keputusan.';

    public ?string $activeDocumentId = null;

    public bool $showNoteDrawer = false;

    public string $pendingStatus = '';

    public string $noteText = '';

    public bool $showDecisionDrawer = false;

    public string $decision = '';

    public string $decisionNotes = '';

    public bool $dataRevisionRequired = false;

    public function mount(string $application, ActivityCompletionService $service): void
    {
        Gate::authorize('viewAny', ActivityCompletion::class);

        $this->applicationId = $application;
        $record = $service->findForAdmin($application);
        $this->title = 'Penyelesaian '.$record->displayNumber();
    }

    public function render(ActivityCompletionService $service)
    {
        $application = $service->findForAdmin($this->applicationId);
        $completion = $application->activityCompletion;
        $requirements = $service->requirementsFor($application);
        $currentDocuments = $completion?->documents->where('is_current', true)->keyBy('service_requirement_id') ?? collect();

        $checklist = $requirements->map(fn ($requirement) => [
            'requirement' => $requirement,
            'document' => $currentDocuments->get($requirement->id),
            'history' => $completion?->documents
                ->where('service_requirement_id', $requirement->id)
                ->where('is_current', false)
                ->values() ?? collect(),
        ]);

        $activeDocument = $completion?->documents->firstWhere('id', $this->activeDocumentId)
            ?? $currentDocuments->first();

        $user = auth()->user();
        $isAwaiting = (bool) $completion?->isAwaitingVerification();
        $readiness = $service->approvalReadiness($application);

        $requiredTotal = $requirements->where('is_required', true)->count();
        $requiredApproved = $requirements->where('is_required', true)
            ->filter(fn ($requirement) => $currentDocuments->get($requirement->id)?->isApproved())
            ->count();

        return view('livewire.completion.show', [
            'application' => $application,
            'completion' => $completion,
            'checklist' => $checklist,
            'activeDocument' => $activeDocument,
            'readiness' => $readiness,
            'progress' => $requiredTotal > 0 ? round($requiredApproved / $requiredTotal * 100) : ($readiness['ready'] ? 100 : 0),
            'requiredApproved' => $requiredApproved,
            'requiredTotal' => $requiredTotal,
            'canVerify' => $isAwaiting && $user?->can('verify', $completion),
            'canApprove' => $isAwaiting && $user?->can('approve', $completion),
            'canReject' => $isAwaiting && $user?->can('reject', $completion),
            'activities' => $this->completionActivities($application),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function selectDocument(string $documentId): void
    {
        $this->activeDocumentId = $documentId;
    }

    public function openNoteDrawer(string $documentId, string $status): void
    {
        $this->activeDocumentId = $documentId;
        $this->pendingStatus = DocumentVerificationStatus::tryFrom($status)?->value ?? '';
        $this->noteText = '';
        $this->resetValidation();
        $this->showNoteDrawer = $this->pendingStatus !== '';
    }

    public function closeNoteDrawer(): void
    {
        $this->showNoteDrawer = false;
        $this->pendingStatus = '';
        $this->noteText = '';
        $this->resetValidation();
    }

    public function submitVerification(VerifyCompletionDocumentAction $action): void
    {
        if (! $this->activeDocumentId || blank($this->pendingStatus)) {
            return;
        }

        $this->authorizeCompletion('verify');

        $validated = $this->validateFormRequest(VerifyCompletionDocumentRequest::class, [
            'document_id' => $this->activeDocumentId,
            'status' => $this->pendingStatus,
            'notes' => $this->noteText ?: null,
        ]);

        try {
            $action->execute($this->applicationId, $validated);
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first() ?: 'Gagal menyimpan verifikasi dokumen.');

            return;
        }

        $this->toastSuccess('Dokumen ditandai: '.DocumentVerificationStatus::from($this->pendingStatus)->label().'.');
        $this->closeNoteDrawer();
    }

    public function openDecision(string $decision): void
    {
        if (! in_array($decision, [CompletionDecisionData::APPROVE, CompletionDecisionData::REVISION, CompletionDecisionData::REJECT], true)) {
            return;
        }

        $this->decision = $decision;
        $this->decisionNotes = '';
        $this->dataRevisionRequired = false;
        $this->resetValidation();
        $this->showDecisionDrawer = true;
    }

    public function closeDecision(): void
    {
        $this->showDecisionDrawer = false;
        $this->decision = '';
        $this->decisionNotes = '';
        $this->dataRevisionRequired = false;
        $this->resetValidation();
    }

    public function submitDecision(DecideCompletionAction $action): void
    {
        $this->authorizeCompletion($this->decision === CompletionDecisionData::APPROVE ? 'approve' : 'reject');

        $validated = $this->validateFormRequest(DecideCompletionRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->decisionNotes ?: null,
            'data_revision_required' => $this->dataRevisionRequired,
        ]);

        try {
            $application = $action->execute($this->applicationId, $validated);
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first() ?: 'Keputusan tidak dapat disimpan.');

            return;
        }

        $message = match ($this->decision) {
            CompletionDecisionData::APPROVE => 'Penyelesaian disetujui. Surat Keterangan Selesai telah diterbitkan.',
            CompletionDecisionData::REVISION => 'Permintaan revisi dikirim ke pemohon.',
            default => 'Konfirmasi selesai kegiatan ditolak.',
        };

        $this->closeDecision();
        $this->toastSuccess($message);
        $this->title = 'Penyelesaian '.$application->displayNumber();
    }

    public function download(string $documentId, ActivityCompletionService $service): ?StreamedResponse
    {
        $application = $service->findForAdmin($this->applicationId);
        /** @var ActivityCompletionDocument|null $document */
        $document = $application->activityCompletion?->documents->firstWhere('id', $documentId);
        $disk = Storage::disk(config('diklat.completion.disk', 'public'));

        if (! $document || ! $document->file_path || ! $disk->exists($document->file_path)) {
            $this->toastError('File dokumen tidak ditemukan.');

            return null;
        }

        return $disk->download($document->file_path, $document->original_name);
    }

    /**
     * @return Collection<int, ApplicationActivity>
     */
    protected function completionActivities(Application $application): Collection
    {
        $since = $application->issuedLetter?->issued_at?->copy()->subMinute();

        return $application->activities
            ->filter(function ($activity) use ($since): bool {
                if ($activity->type?->isCompletionActivity()) {
                    return true;
                }

                return in_array($activity->type?->value, ['letter_issued', 'status_changed'], true)
                    && $since !== null
                    && $activity->occurred_at?->greaterThanOrEqualTo($since);
            })
            ->values();
    }

    protected function authorizeCompletion(string $ability): void
    {
        /** @var Application $application */
        $application = app(ActivityCompletionService::class)->findForAdmin($this->applicationId);
        $completion = $application->activityCompletion ?? abort(404);

        Gate::authorize($ability, $completion);
    }
}
