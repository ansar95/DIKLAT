<?php

namespace App\Services\Verification;

use App\DTOs\Verification\DocumentVerificationData;
use App\Events\Verification\ApplicationRejectedAfterVerification;
use App\Events\Verification\ApplicationRevisionRequested;
use App\Events\Verification\ApplicationVerificationApproved;
use App\Events\Verification\DocumentVerified;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Master\ServiceRequirement;
use App\Repositories\VerificationRepository;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VerificationService extends BaseService
{
    public function __construct(
        protected VerificationRepository $repository,
        protected ApplicationAuditService $auditService,
        protected ApplicationMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        $params['with'] = [
            'applicant',
            'service',
            'hospitalUnits',
        ];

        return $this->repository->paginateFiltered($params);
    }

    public function find(string $id): Application
    {
        return $this->repository->findDetailed($id);
    }

    public function startVerification(string $applicationId): Application
    {
        return DB::transaction(function () use ($applicationId) {
            /** @var Application $application */
            $application = $this->repository->findDetailed($applicationId);
            $this->assertVerifiable($application);

            if ($application->verification_started_at) {
                return $application;
            }

            $before = ['status' => $application->status?->value];

            $application->update([
                'verification_started_at' => now(),
            ]);

            $application = $application->fresh([
                'applicant',
                'service.requirements',
                'documents.requirement',
                'activities.performer',
            ]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::VerificationStarted,
                'Proses verifikasi berkas dimulai.',
                $before,
                ['status' => $application->status?->value, 'verification_started_at' => now()->toIso8601String()],
            );

            return $application;
        });
    }

    public function verifyDocument(string $applicationId, DocumentVerificationData $data): Application
    {
        return DB::transaction(function () use ($applicationId, $data) {
            /** @var Application $application */
            $application = $this->repository->findDetailed($applicationId);
            $this->assertVerifiable($application, allowRevisionStatus: true);

            if (! $application->verification_started_at) {
                $application->update(['verification_started_at' => now()]);
                $this->auditService->record(
                    $application,
                    ApplicationActivityType::VerificationStarted,
                    'Proses verifikasi berkas dimulai.',
                );
            }

            /** @var ApplicationDocument|null $document */
            $document = $application->documents->firstWhere('id', $data->document_id);

            if (! $document) {
                throw ValidationException::withMessages([
                    'document_id' => 'Dokumen tidak ditemukan pada permohonan ini.',
                ]);
            }

            $status = DocumentVerificationStatus::from($data->status);

            if ($status->requiresNote() && blank($data->notes)) {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi jika status Perlu Revisi atau Ditolak.',
                ]);
            }

            if ($document->isApproved() && $status !== DocumentVerificationStatus::Approved) {
                // Super Admin may override; for now allow staff override with audit
            }

            $oldStatus = $document->verification_status?->value;
            $oldNotes = $document->verification_notes;

            $document->update([
                'verification_status' => $status->value,
                'verification_notes' => $data->notes,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $activityType = match ($status) {
                DocumentVerificationStatus::Approved => ApplicationActivityType::DocumentApproved,
                DocumentVerificationStatus::RevisionRequired => ApplicationActivityType::DocumentRevisionRequested,
                DocumentVerificationStatus::Rejected => ApplicationActivityType::DocumentRejected,
                default => ApplicationActivityType::Updated,
            };

            $requirementName = $document->requirement?->name ?? 'Dokumen';

            $this->auditService->record(
                $application,
                $activityType,
                $requirementName.': '.$status->label()
                    .(filled($data->notes) ? ' — '.$data->notes : ''),
                [
                    'document_id' => $document->id,
                    'verification_status' => $oldStatus,
                    'verification_notes' => $oldNotes,
                ],
                [
                    'document_id' => $document->id,
                    'verification_status' => $status->value,
                    'verification_notes' => $data->notes,
                ],
            );

            if (filled($data->notes) && $data->notes !== $oldNotes) {
                $this->auditService->record(
                    $application,
                    ApplicationActivityType::VerificationNoteAdded,
                    'Catatan untuk "'.$requirementName.'": '.$data->notes,
                );
            }

            event(new DocumentVerified($application->fresh(), $document->fresh(), $status));

            return $this->recalculateApplicationStatus($application->id);
        });
    }

    public function replaceRevisionDocument(
        string $applicationId,
        string $documentId,
        UploadedFile $file,
        bool $asSuperAdmin = false,
        ?string $documentNumber = null,
    ): Application {
        return DB::transaction(function () use ($applicationId, $documentId, $file, $asSuperAdmin, $documentNumber) {
            /** @var Application $application */
            $application = $this->repository->findDetailed($applicationId);

            /** @var ApplicationDocument|null $document */
            $document = $application->documents->firstWhere('id', $documentId);

            if (! $document) {
                throw ValidationException::withMessages([
                    'document_id' => 'Dokumen tidak ditemukan.',
                ]);
            }

            $canReplace = $asSuperAdmin
                || (
                    $application->status === ApplicationStatus::RevisionRequired
                    && $document->needsRevision()
                );

            if (! $canReplace) {
                throw ValidationException::withMessages([
                    'document_id' => 'Dokumen ini tidak dapat diganti. Hanya dokumen yang diminta revisi yang boleh diunggah ulang.',
                ]);
            }

            /** @var ServiceRequirement $requirement */
            $requirement = $document->requirement;
            $mimes = collect(explode(',', (string) $requirement->allowed_mimes))
                ->map(fn ($m) => trim(strtolower($m)))
                ->filter()
                ->all();

            $extension = strtolower((string) $file->getClientOriginalExtension());
            if ($mimes !== [] && ! in_array($extension, $mimes, true)) {
                throw ValidationException::withMessages([
                    'file' => 'Format file tidak sesuai. Diizinkan: '.implode(', ', $mimes),
                ]);
            }

            if ($file->getSize() > ((int) $requirement->max_size_kb * 1024)) {
                throw ValidationException::withMessages([
                    'file' => 'Ukuran file melebihi batas '.$requirement->max_size_kb.' KB.',
                ]);
            }

            $normalizedNumber = filled($documentNumber) ? trim($documentNumber) : null;
            if (blank($normalizedNumber)) {
                throw ValidationException::withMessages([
                    'document_number' => 'Nomor surat/dokumen wajib diisi saat mengunggah ulang berkas.',
                ]);
            }

            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            $path = $file->store('applications/'.$application->id, 'public');

            $document->update([
                'document_number' => $normalizedNumber,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize() ?: null,
                'uploaded_by' => Auth::id(),
                'verification_status' => DocumentVerificationStatus::Pending->value,
                'verification_notes' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::DocumentReplaced,
                'Dokumen "'.($requirement->name ?? 'Dokumen').'" diganti untuk revisi.',
            );

            if ($application->status === ApplicationStatus::RevisionRequired) {
                $fresh = $this->repository->findDetailed($application->id);
                $stillNeedsRevision = $fresh->documents->contains(
                    fn (ApplicationDocument $doc): bool => $doc->needsRevision()
                );

                if (! $stillNeedsRevision) {
                    $this->changeStatus(
                        $fresh,
                        ApplicationStatus::AwaitingVerification,
                        ApplicationActivityType::StatusChanged,
                        'Status dikembalikan ke Menunggu Verifikasi setelah seluruh dokumen revisi diunggah ulang.',
                    );
                }

                return $this->repository->findDetailed($application->id);
            }

            return $this->repository->findDetailed($application->id);
        });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Application>
     */
    public function forExport(array $params = []): Collection
    {
        return $this->repository->exportQuery($params);
    }

    protected function recalculateApplicationStatus(string $applicationId): Application
    {
        /** @var Application $application */
        $application = $this->repository->findDetailed($applicationId);

        $required = ServiceRequirement::query()
            ->where('service_id', $application->service_id)
            ->forApplication()
            ->active()
            ->where('is_required', true)
            ->get();

        $documents = $application->documents->keyBy('service_requirement_id');

        $missing = 0;
        $pending = 0;
        $revision = 0;
        $rejected = 0;
        $approved = 0;
        $revisionNotes = [];

        foreach ($required as $requirement) {
            /** @var ApplicationDocument|null $doc */
            $doc = $documents->get($requirement->id);

            if (! $doc) {
                $missing++;

                continue;
            }

            $status = $doc->verification_status ?? DocumentVerificationStatus::Pending;

            if ($status === DocumentVerificationStatus::Approved) {
                $approved++;
            } elseif ($status === DocumentVerificationStatus::RevisionRequired) {
                $revision++;
                $revisionNotes[] = $requirement->name.': '.($doc->verification_notes ?: 'Perlu revisi');
            } elseif ($status === DocumentVerificationStatus::Rejected) {
                $rejected++;
                $revisionNotes[] = $requirement->name.': '.($doc->verification_notes ?: 'Ditolak');
            } else {
                $pending++;
            }
        }

        // Still working — keep awaiting verification (or stay in revision if already)
        if ($missing > 0 || $pending > 0) {
            if ($application->status === ApplicationStatus::AwaitingTariff) {
                // Should not happen mid-flight; revert if incomplete
                $this->changeStatus(
                    $application,
                    ApplicationStatus::AwaitingVerification,
                    ApplicationActivityType::StatusChanged,
                    'Status dikembalikan karena masih ada dokumen yang belum diverifikasi.',
                );
            }

            return $this->repository->findDetailed($applicationId);
        }

        if ($rejected > 0) {
            $updated = $this->changeStatus(
                $application,
                ApplicationStatus::Rejected,
                ApplicationActivityType::ApplicationRejected,
                'Permohonan ditolak karena terdapat dokumen wajib yang ditolak.',
                [
                    'verification_completed_at' => now(),
                    'verified_by' => Auth::id(),
                ],
            );

            $this->mailNotifier->sendRejected($updated, implode("\n", $revisionNotes));
            event(new ApplicationRejectedAfterVerification($updated));

            return $updated;
        }

        if ($revision > 0) {
            $updated = $this->changeStatus(
                $application,
                ApplicationStatus::RevisionRequired,
                ApplicationActivityType::RevisionRequested,
                'Permohonan memerlukan revisi dokumen.',
                [
                    'verification_completed_at' => null,
                    'verified_by' => Auth::id(),
                ],
            );

            $this->mailNotifier->sendRevisionRequired($updated, implode("\n", $revisionNotes));
            event(new ApplicationRevisionRequested($updated));

            return $updated;
        }

        // All required approved
        $updated = $this->changeStatus(
            $application,
            ApplicationStatus::AwaitingTariff,
            ApplicationActivityType::VerificationApproved,
            'Seluruh dokumen wajib telah sesuai. Permohonan diteruskan ke penetapan tarif.',
            [
                'verification_completed_at' => now(),
                'verified_by' => Auth::id(),
            ],
        );

        $this->mailNotifier->sendVerificationApproved($updated);
        event(new ApplicationVerificationApproved($updated));

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function changeStatus(
        Application $application,
        ApplicationStatus $newStatus,
        ApplicationActivityType $activityType,
        string $description,
        array $extra = [],
    ): Application {
        $oldStatus = $application->status;

        if ($oldStatus === $newStatus) {
            return $application->fresh([
                'applicant',
                'service.requirements',
                'documents.requirement',
                'activities.performer',
            ]) ?? $application;
        }

        $application->update(array_merge([
            'status' => $newStatus->value,
        ], $extra));

        $fresh = $application->fresh([
            'applicant',
            'service.requirements',
            'documents.requirement',
            'activities.performer',
        ]);

        $this->auditService->record(
            $fresh,
            $activityType,
            $description,
            ['status' => $oldStatus?->value],
            ['status' => $newStatus->value],
        );

        $this->auditService->record(
            $fresh,
            ApplicationActivityType::StatusChanged,
            'Status berubah dari '.($oldStatus?->label() ?? '-').' menjadi '.$newStatus->label().'.',
            ['status' => $oldStatus?->value],
            ['status' => $newStatus->value],
        );

        return $fresh;
    }

    protected function assertVerifiable(Application $application, bool $allowRevisionStatus = false): void
    {
        if ($application->isDraft() || blank($application->submitted_at)) {
            throw ValidationException::withMessages([
                'status' => 'Draft tidak dapat diverifikasi.',
            ]);
        }

        $allowed = [ApplicationStatus::AwaitingVerification];

        if ($allowRevisionStatus) {
            $allowed[] = ApplicationStatus::RevisionRequired;
        }

        if (! in_array($application->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'Permohonan ini tidak berada pada antrean verifikasi aktif.',
            ]);
        }
    }
}
