<?php

namespace App\Livewire\Applications;

use App\Actions\Application\DeleteApplicationAction;
use App\Actions\Application\SubmitApplicationAction;
use App\Actions\Verification\ReplaceRevisionDocumentAction;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Models\ActivityCompletion;
use App\Models\Master\ResearchType;
use App\Services\Application\ApplicationService;
use App\Services\Approval\ApprovalService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\CollectionType;
use App\Support\Enums\ParticipantMode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Detail Pengajuan')]
class Show extends Component
{
    use InteractsWithToast;
    use WithFileUploads;
    use WithPageMeta;

    public string $applicationId;

    public string $title = 'Detail Pengajuan';

    public string $description = 'Ringkasan lengkap data pengajuan dan riwayat aktivitas.';

    public ?string $replacingDocumentId = null;

    public $replacementFile = null;

    public string $replacementDocumentNumber = '';

    public function mount(string $application): void
    {
        $this->applicationId = $application;
        $record = app(ApplicationService::class)->find($application);
        $this->title = 'Pengajuan '.$record->displayNumber();
    }

    public function render(ApplicationService $service)
    {
        $application = $service->find($this->applicationId);
        $application->loadMissing(['issuedLetter', 'completionLetter.signatory', 'activityCompletion']);
        $form = $application->form_data ?? [];
        $researchType = null;

        if (! empty($form['research_type_id'])) {
            $researchType = ResearchType::query()->find($form['research_type_id']);
        }

        $participantMode = null;
        if (! empty($form['participant_mode'])) {
            $participantMode = ParticipantMode::tryFrom((string) $form['participant_mode']);
        }

        $collectionTypeLabel = CollectionType::labelFor(
            $form['collection_type'] ?? null,
            $form['collection_type_other'] ?? null,
        );

        $revisionDocuments = $application->status === ApplicationStatus::RevisionRequired
            ? $application->documents->filter->needsRevision()->values()
            : collect();

        return view('livewire.applications.show', [
            'application' => $application,
            'form' => $form,
            'researchType' => $researchType,
            'participantMode' => $participantMode,
            'collectionTypeLabel' => $collectionTypeLabel,
            'requirements' => $application->service?->requirements ?? collect(),
            'revisionDocuments' => $revisionDocuments,
            'canReviseDocuments' => $application->status === ApplicationStatus::RevisionRequired,
            'letter' => $application->issuedLetter,
            'completionLetter' => $application->completionLetter,
            'completion' => $application->activityCompletion,
            'canConfirmCompletion' => $application->canConfirmCompletion()
                && auth()->user()?->can('submit', [ActivityCompletion::class, $application]),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function downloadLetter(): ?StreamedResponse
    {
        $application = app(ApplicationService::class)->find($this->applicationId);
        $letter = $application->issuedLetter;

        if (! $letter) {
            $this->toastError('Surat izin belum diterbitkan untuk pengajuan ini.');

            return null;
        }

        try {
            $letter = app(ApprovalService::class)->markLetterDownloaded($letter->id);
            $disk = config('diklat.letter.disk', 'public');

            if (! Storage::disk($disk)->exists($letter->pdf_path)) {
                $this->toastError('File PDF surat tidak ditemukan.');

                return null;
            }

            return Storage::disk($disk)->download(
                $letter->pdf_path,
                'Surat-'.str_replace('/', '-', $letter->letter_number).'.pdf',
            );
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());

            return null;
        }
    }

    public function openReplace(string $documentId): void
    {
        $application = app(ApplicationService::class)->find($this->applicationId);

        if ($application->status !== ApplicationStatus::RevisionRequired) {
            $this->toastError('Pengajuan ini tidak dalam status perlu revisi.');

            return;
        }

        $document = $application->documents->firstWhere('id', $documentId);
        if (! $document || ! $document->needsRevision()) {
            $this->toastError('Hanya dokumen yang diminta revisi yang dapat diunggah ulang.');

            return;
        }

        $this->replacingDocumentId = $documentId;
        $this->replacementFile = null;
        $this->replacementDocumentNumber = (string) ($document->document_number ?? '');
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
        if (! $this->replacingDocumentId) {
            return;
        }

        if (! $this->replacementFile) {
            $this->addError('replacementFile', 'Pilih file pengganti terlebih dahulu.');

            return;
        }

        if (trim($this->replacementDocumentNumber) === '') {
            $this->addError('replacementDocumentNumber', 'Nomor surat/dokumen wajib diisi.');

            return;
        }

        try {
            $application = $action->execute(
                $this->applicationId,
                $this->replacingDocumentId,
                $this->replacementFile,
                false,
                $this->replacementDocumentNumber,
            );
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'Gagal mengunggah ulang dokumen.';
            $field = array_key_exists('document_number', $e->errors())
                ? 'replacementDocumentNumber'
                : 'replacementFile';
            $this->addError($field, $message);

            return;
        }

        $this->cancelReplace();

        if ($application->status === ApplicationStatus::AwaitingVerification) {
            $this->toastSuccess('Semua dokumen revisi sudah diunggah ulang. Pengajuan kembali menunggu verifikasi.');
        } else {
            $this->toastSuccess('Dokumen revisi berhasil diunggah ulang. Lanjutkan dokumen revisi yang tersisa.');
        }

        $this->title = 'Pengajuan '.$application->displayNumber();
    }

    public function submit(SubmitApplicationAction $action): void
    {
        $record = $action->execute($this->applicationId);
        $this->toastSuccess('Pengajuan berhasil dikirim. Nomor: '.$record->registration_number);
    }

    public function delete(DeleteApplicationAction $action): void
    {
        $action->execute($this->applicationId);
        $this->toastSuccess('Draft pengajuan berhasil dihapus.');
        $this->redirect(route('applications.index'), navigate: true);
    }
}
