<?php

namespace App\Livewire\Verification;

use App\Actions\Verification\ReplaceRevisionDocumentAction;
use App\Actions\Verification\StartVerificationAction;
use App\Actions\Verification\VerifyDocumentAction;
use App\Http\Requests\Verification\VerifyDocumentRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\ApplicationDocument;
use App\Services\Verification\VerificationService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\DocumentVerificationStatus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Detail Verifikasi')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public string $applicationId;

    public string $title = 'Detail Verifikasi';

    public string $description = 'Periksa dokumen dan berikan keputusan verifikasi.';

    public ?string $activeDocumentId = null;

    public string $noteStatus = '';

    public string $noteText = '';

    public bool $showNoteDrawer = false;

    public bool $confirmingAction = false;

    public string $pendingStatus = '';

    public $replacementFile = null;

    public ?string $replacingDocumentId = null;

    public string $replacementDocumentNumber = '';

    public function mount(string $application, VerificationService $service, StartVerificationAction $start): void
    {
        $this->applicationId = $application;
        $record = $service->find($application);

        if (in_array($record->status, [
            ApplicationStatus::AwaitingVerification,
            ApplicationStatus::RevisionRequired,
        ], true)) {
            $record = $start->execute($application);
        }

        $this->title = 'Verifikasi '.$record->displayNumber();
    }

    public function render(VerificationService $service)
    {
        $application = $service->find($this->applicationId);

        $requirements = $application->service?->requirements ?? collect();
        $documentsByRequirement = $application->documents->keyBy('service_requirement_id');

        $checklist = $requirements->map(function ($requirement) use ($documentsByRequirement) {
            /** @var ApplicationDocument|null $document */
            $document = $documentsByRequirement->get($requirement->id);

            return [
                'requirement' => $requirement,
                'document' => $document,
            ];
        });

        $activeDocument = $this->activeDocumentId
            ? $application->documents->firstWhere('id', $this->activeDocumentId)
            : $application->documents->first();

        return view('livewire.verification.show', [
            'application' => $application,
            'checklist' => $checklist,
            'activeDocument' => $activeDocument,
            'canVerify' => in_array($application->status, [
                ApplicationStatus::AwaitingVerification,
                ApplicationStatus::RevisionRequired,
            ], true),
            'statuses' => [
                DocumentVerificationStatus::Approved,
                DocumentVerificationStatus::RevisionRequired,
                DocumentVerificationStatus::Rejected,
            ],
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function selectDocument(string $documentId): void
    {
        $this->activeDocumentId = $documentId;
    }

    public function openNoteDrawer(string $documentId, string $status): void
    {
        $this->activeDocumentId = $documentId;
        $this->pendingStatus = $status;
        $this->noteStatus = $status;
        $this->noteText = '';
        $this->showNoteDrawer = true;
        $this->confirmingAction = false;
    }

    public function closeNoteDrawer(): void
    {
        $this->showNoteDrawer = false;
        $this->confirmingAction = false;
        $this->pendingStatus = '';
        $this->noteText = '';
        $this->resetValidation();
    }

    public function confirmApprove(string $documentId): void
    {
        $this->activeDocumentId = $documentId;
        $this->pendingStatus = DocumentVerificationStatus::Approved->value;
        $this->noteStatus = DocumentVerificationStatus::Approved->value;
        $this->noteText = '';
        $this->confirmingAction = true;
        $this->showNoteDrawer = true;
    }

    public function submitVerification(VerifyDocumentAction $action): void
    {
        $documentId = $this->activeDocumentId;
        if (! $documentId || blank($this->pendingStatus)) {
            return;
        }

        $payload = [
            'document_id' => $documentId,
            'status' => $this->pendingStatus,
            'notes' => $this->noteText ?: null,
        ];

        $validated = $this->validateFormRequest(VerifyDocumentRequest::class, $payload);
        $application = $action->execute($this->applicationId, $validated);

        $label = DocumentVerificationStatus::from($this->pendingStatus)->label();
        $this->toastSuccess('Dokumen ditandai: '.$label.'. Status saat ini: '.$application->status?->label());
        $this->closeNoteDrawer();
        $this->title = 'Verifikasi '.$application->displayNumber();
    }

    public function openReplace(string $documentId): void
    {
        $application = app(VerificationService::class)->find($this->applicationId);
        $document = $application->documents->firstWhere('id', $documentId);

        $this->replacingDocumentId = $documentId;
        $this->replacementFile = null;
        $this->replacementDocumentNumber = (string) ($document?->document_number ?? '');
        $this->resetValidation();
    }

    public function cancelReplace(): void
    {
        $this->replacingDocumentId = null;
        $this->replacementFile = null;
        $this->replacementDocumentNumber = '';
        $this->resetValidation();
    }

    public function replaceDocument(ReplaceRevisionDocumentAction $action): void
    {
        if (! $this->replacingDocumentId || ! $this->replacementFile) {
            $this->addError('replacementFile', 'Pilih file pengganti terlebih dahulu.');

            return;
        }

        if (trim($this->replacementDocumentNumber) === '') {
            $this->addError('replacementDocumentNumber', 'Nomor surat/dokumen wajib diisi.');

            return;
        }

        $action->execute(
            $this->applicationId,
            $this->replacingDocumentId,
            $this->replacementFile,
            true,
            $this->replacementDocumentNumber,
        );

        $this->toastSuccess('Dokumen berhasil diganti.');
        $this->cancelReplace();
    }

    public function download(string $documentId, VerificationService $service): StreamedResponse
    {
        $application = $service->find($this->applicationId);
        /** @var ApplicationDocument $document */
        $document = $application->documents->firstWhere('id', $documentId)
            ?? abort(404);

        return response()->streamDownload(function () use ($document): void {
            echo \Illuminate\Support\Facades\Storage::disk('public')->get($document->file_path);
        }, $document->original_name, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
        ]);
    }
}
