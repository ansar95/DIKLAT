<?php

namespace App\Services\Completion;

use App\Contracts\Repositories\ActivityCompletionRepositoryInterface;
use App\DTOs\Completion\ActivityCompletionData;
use App\DTOs\Completion\CompletionDecisionData;
use App\DTOs\Completion\CompletionDocumentVerificationData;
use App\Events\Completion\CompletionApproved;
use App\Events\Completion\CompletionRejected;
use App\Events\Completion\CompletionRevisionRequested;
use App\Events\Completion\CompletionSubmitted;
use App\Models\ActivityCompletion;
use App\Models\ActivityCompletionDocument;
use App\Models\ActivityCompletionVersion;
use App\Models\Application;
use App\Models\Master\ServiceRequirement;
use App\Models\User;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\CompletionStatus;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ActivityCompletionService extends BaseService
{
    public function __construct(
        protected ActivityCompletionRepositoryInterface $repository,
        protected ApplicationAuditService $auditService,
        protected ApplicationMailNotifier $mailNotifier,
        protected CompletionLetterService $letterService,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateApplications($params);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->repository->statusCounts($filters);
    }

    public function findForAdmin(string $applicationId): Application
    {
        $application = $this->repository->findApplicationDetailed($applicationId);
        $this->assertPermitIssued($application);

        return $application;
    }

    public function findForApplicant(string $applicationId, User $user): Application
    {
        $application = $this->repository->findApplicationDetailed($applicationId);

        if (! $application->isOwnedBy($user)) {
            throw new AuthorizationException('Anda tidak memiliki akses ke permohonan ini.');
        }

        $this->assertPermitIssued($application);

        return $application;
    }

    /**
     * Persyaratan pasca kegiatan aktif dari Master Persyaratan untuk layanan permohonan.
     *
     * @return Collection<int, ServiceRequirement>
     */
    public function requirementsFor(Application $application): Collection
    {
        if ($application->relationLoaded('service') && $application->service?->relationLoaded('postActivityRequirements')) {
            return $application->service->postActivityRequirements->where('is_active', true)->values();
        }

        return ServiceRequirement::query()
            ->where('service_id', $application->service_id)
            ->postActivity()
            ->active()
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @param  array<string, UploadedFile|null>  $files  keyed by service_requirement_id
     */
    public function saveDraft(string $applicationId, ActivityCompletionData $data, array $files = []): Application
    {
        return DB::transaction(function () use ($applicationId, $data, $files) {
            $application = $this->lockForApplicant($applicationId);
            $completion = $this->ensureCompletion($application);

            $this->applyApplicantChanges($application, $completion, $data, $files);

            $this->auditService->record(
                $application,
                ApplicationActivityType::CompletionDraftSaved,
                'Draft konfirmasi selesai kegiatan disimpan.',
            );

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    /**
     * @param  array<string, UploadedFile|null>  $files  keyed by service_requirement_id
     */
    public function submit(string $applicationId, ActivityCompletionData $data, array $files = []): Application
    {
        return DB::transaction(function () use ($applicationId, $data, $files) {
            $application = $this->lockForApplicant($applicationId);
            $completion = $this->ensureCompletion($application);
            $isResubmission = $completion->status === CompletionStatus::RevisionRequired;

            $this->applyApplicantChanges($application, $completion, $data, $files);

            $completion = $completion->fresh(['hospitalUnits', 'currentDocuments.requirement']);
            $this->assertReadyForSubmit($application, $completion);

            $now = now();
            $version = (int) $completion->version + 1;
            $oldStatus = $completion->status;

            $completion->update([
                'status' => CompletionStatus::AwaitingVerification->value,
                'statement_agreed' => true,
                'statement_agreed_at' => $now,
                'data_revision_required' => false,
                'version' => $version,
                'first_submitted_at' => $completion->first_submitted_at ?? $now,
                'submitted_at' => $now,
                'submitted_by' => Auth::id(),
            ]);

            ActivityCompletionVersion::query()->create([
                'activity_completion_id' => $completion->id,
                'version' => $version,
                'snapshot' => $this->snapshot($completion->fresh(['hospitalUnits', 'currentDocuments.requirement'])),
                'submitted_by' => Auth::id(),
                'submitted_at' => $now,
            ]);

            $this->auditService->record(
                $application,
                $isResubmission ? ApplicationActivityType::CompletionResubmitted : ApplicationActivityType::CompletionSubmitted,
                $isResubmission
                    ? 'Perbaikan konfirmasi selesai kegiatan dikirim ulang (versi '.$version.').'
                    : 'Konfirmasi selesai kegiatan dikirim untuk diverifikasi.',
                ['completion_status' => $oldStatus?->value],
                ['completion_status' => CompletionStatus::AwaitingVerification->value, 'version' => $version],
            );

            $application = $this->syncApplicationStatus($application, CompletionStatus::AwaitingVerification);
            $completion = $completion->fresh(['application']);

            $this->mailNotifier->sendCompletionSubmitted($application, $completion);
            event(new CompletionSubmitted($completion));

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    /**
     * Hapus dokumen yang belum pernah dikirim (hanya saat status draft).
     */
    public function removeDraftDocument(string $applicationId, string $documentId): Application
    {
        return DB::transaction(function () use ($applicationId, $documentId) {
            $application = $this->lockForApplicant($applicationId);
            $completion = $application->activityCompletion;

            if (! $completion || $completion->status !== CompletionStatus::Draft) {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen hanya dapat dihapus saat konfirmasi masih berupa draft.',
                ]);
            }

            /** @var ActivityCompletionDocument|null $document */
            $document = $completion->documents()->where('id', $documentId)->first();

            if (! $document) {
                throw ValidationException::withMessages(['document' => 'Dokumen tidak ditemukan.']);
            }

            $this->deleteFile($document->file_path);
            $document->forceDelete();

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    public function verifyDocument(string $applicationId, CompletionDocumentVerificationData $data): Application
    {
        return DB::transaction(function () use ($applicationId, $data) {
            $application = $this->repository->findApplicationDetailed($applicationId);
            $completion = $this->assertAwaitingVerification($application);

            /** @var ActivityCompletionDocument|null $document */
            $document = $completion->documents
                ->first(fn (ActivityCompletionDocument $doc) => $doc->id === $data->document_id && $doc->is_current);

            if (! $document) {
                throw ValidationException::withMessages([
                    'document_id' => 'Dokumen tidak ditemukan pada konfirmasi ini.',
                ]);
            }

            if ($data->status === DocumentVerificationStatus::Pending) {
                throw ValidationException::withMessages(['status' => 'Status verifikasi tidak valid.']);
            }

            if ($data->status->requiresNote() && blank($data->notes)) {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi jika status Perlu Revisi atau Ditolak.',
                ]);
            }

            $old = [
                'document_id' => $document->id,
                'verification_status' => $document->verification_status?->value,
                'verification_notes' => $document->verification_notes,
            ];

            $document->update([
                'verification_status' => $data->status->value,
                'verification_notes' => $data->notes,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $activityType = match ($data->status) {
                DocumentVerificationStatus::Approved => ApplicationActivityType::CompletionDocumentApproved,
                DocumentVerificationStatus::RevisionRequired => ApplicationActivityType::CompletionDocumentRevisionRequested,
                default => ApplicationActivityType::CompletionDocumentRejected,
            };

            $this->auditService->record(
                $application,
                $activityType,
                ($document->requirement?->name ?? 'Dokumen').' (v'.$document->version.'): '.$data->status->label()
                    .(filled($data->notes) ? ' — '.$data->notes : ''),
                $old,
                [
                    'document_id' => $document->id,
                    'verification_status' => $data->status->value,
                    'verification_notes' => $data->notes,
                ],
            );

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    public function decide(string $applicationId, CompletionDecisionData $data): Application
    {
        return match ($data->decision) {
            CompletionDecisionData::APPROVE => $this->approve($applicationId, $data),
            CompletionDecisionData::REVISION => $this->requestRevision($applicationId, $data),
            CompletionDecisionData::REJECT => $this->reject($applicationId, $data),
            default => throw ValidationException::withMessages(['decision' => 'Keputusan tidak valid.']),
        };
    }

    /**
     * @return array{ready: bool, issues: list<string>}
     */
    public function approvalReadiness(Application $application): array
    {
        $completion = $application->activityCompletion;
        $issues = [];

        if (! $completion || $completion->status !== CompletionStatus::AwaitingVerification) {
            return ['ready' => false, 'issues' => ['Konfirmasi tidak berada pada tahap verifikasi.']];
        }

        $current = $completion->relationLoaded('documents')
            ? $completion->documents->where('is_current', true)
            : $completion->currentDocuments()->with('requirement')->get();
        $byRequirement = $current->keyBy('service_requirement_id');

        foreach ($this->requirementsFor($application)->where('is_required', true) as $requirement) {
            /** @var ActivityCompletionDocument|null $document */
            $document = $byRequirement->get($requirement->id);

            if (! $document) {
                $issues[] = 'Dokumen wajib "'.$requirement->name.'" belum diunggah.';
            } elseif (! $document->isApproved()) {
                $issues[] = 'Dokumen wajib "'.$requirement->name.'" belum disetujui.';
            }
        }

        foreach ($current as $document) {
            if (! $document->requirement?->is_required && ! $document->isApproved()) {
                $issues[] = 'Dokumen "'.($document->requirement?->name ?? 'Pendukung').'" belum diverifikasi sebagai sesuai.';
            }
        }

        $issues = array_merge($issues, $this->dataIssues($application, $completion));

        if ($completion->data_revision_required) {
            $issues[] = 'Data pelaksanaan masih ditandai perlu revisi.';
        }

        if (! $completion->statement_agreed) {
            $issues[] = 'Pernyataan penyelesaian kegiatan belum disetujui pemohon.';
        }

        return ['ready' => $issues === [], 'issues' => array_values(array_unique($issues))];
    }

    protected function approve(string $applicationId, CompletionDecisionData $data): Application
    {
        return DB::transaction(function () use ($applicationId, $data) {
            $application = $this->repository->findApplicationDetailed($applicationId);
            $completion = $this->assertAwaitingVerification($application);
            $readiness = $this->approvalReadiness($application);

            if (! $readiness['ready']) {
                throw ValidationException::withMessages(['decision' => $readiness['issues']]);
            }

            $completion->update([
                'status' => CompletionStatus::Approved->value,
                'decision_notes' => $data->notes,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::CompletionApproved,
                'Penyelesaian kegiatan disetujui.'.(filled($data->notes) ? ' Catatan: '.$data->notes : ''),
                ['completion_status' => CompletionStatus::AwaitingVerification->value],
                ['completion_status' => CompletionStatus::Approved->value],
            );

            $application = $this->syncApplicationStatus($application, CompletionStatus::Approved);
            $completion = $completion->fresh(['application.applicant', 'application.service', 'application.issuedLetter', 'hospitalUnits', 'letter']);

            $this->letterService->issue($completion);
            $this->mailNotifier->sendCompletionApproved($application, $completion);
            event(new CompletionApproved($completion));

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    protected function requestRevision(string $applicationId, CompletionDecisionData $data): Application
    {
        return DB::transaction(function () use ($applicationId, $data) {
            $application = $this->repository->findApplicationDetailed($applicationId);
            $completion = $this->assertAwaitingVerification($application);

            if (blank($data->notes)) {
                throw ValidationException::withMessages(['notes' => 'Catatan revisi wajib diisi.']);
            }

            $flaggedDocuments = $completion->documents
                ->filter(fn (ActivityCompletionDocument $doc) => $doc->is_current && ($doc->needsRevision() || $doc->isRejected()));

            if ($flaggedDocuments->isEmpty() && ! $data->data_revision_required) {
                throw ValidationException::withMessages([
                    'notes' => 'Tandai minimal satu dokumen sebagai Perlu Revisi/Ditolak atau pilih revisi data pelaksanaan.',
                ]);
            }

            $completion->update([
                'status' => CompletionStatus::RevisionRequired->value,
                'revision_notes' => $data->notes,
                'data_revision_required' => $data->data_revision_required,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $summary = collect([$data->notes]);

            if ($data->data_revision_required) {
                $summary->push('- Data pelaksanaan kegiatan perlu diperbaiki.');
            }

            $flaggedDocuments->each(function (ActivityCompletionDocument $doc) use ($summary): void {
                $summary->push('- '.($doc->requirement?->name ?? 'Dokumen').': '.($doc->verification_notes ?: 'Perlu revisi'));
            });

            $this->auditService->record(
                $application,
                ApplicationActivityType::CompletionRevisionRequested,
                'Revisi konfirmasi selesai diminta: '.$data->notes,
                ['completion_status' => CompletionStatus::AwaitingVerification->value],
                [
                    'completion_status' => CompletionStatus::RevisionRequired->value,
                    'data_revision_required' => $data->data_revision_required,
                    'documents' => $flaggedDocuments->pluck('id')->values()->all(),
                ],
            );

            $application = $this->syncApplicationStatus($application, CompletionStatus::RevisionRequired);
            $completion = $completion->fresh(['application']);

            $this->mailNotifier->sendCompletionRevisionRequired($application, $completion, $summary->implode("\n"));
            event(new CompletionRevisionRequested($completion));

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    protected function reject(string $applicationId, CompletionDecisionData $data): Application
    {
        return DB::transaction(function () use ($applicationId, $data) {
            $application = $this->repository->findApplicationDetailed($applicationId);
            $completion = $this->assertAwaitingVerification($application);

            if (blank($data->notes)) {
                throw ValidationException::withMessages(['notes' => 'Alasan penolakan wajib diisi.']);
            }

            $completion->update([
                'status' => CompletionStatus::Rejected->value,
                'decision_notes' => $data->notes,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::CompletionRejected,
                'Konfirmasi selesai kegiatan ditolak: '.$data->notes,
                ['completion_status' => CompletionStatus::AwaitingVerification->value],
                ['completion_status' => CompletionStatus::Rejected->value],
            );

            $application = $this->syncApplicationStatus($application, CompletionStatus::Rejected);
            $completion = $completion->fresh(['application']);

            $this->mailNotifier->sendCompletionRejected($application, $completion, $data->notes);
            event(new CompletionRejected($completion));

            return $this->repository->findApplicationDetailed($application->id);
        });
    }

    /**
     * @param  array<string, UploadedFile|null>  $files
     */
    protected function applyApplicantChanges(
        Application $application,
        ActivityCompletion $completion,
        ActivityCompletionData $data,
        array $files,
    ): void {
        $isRevision = $completion->status === CompletionStatus::RevisionRequired;
        $canEditData = ! $isRevision || $completion->data_revision_required;

        if ($canEditData) {
            $this->assertDataRules($application, $data);

            $completion->update([
                'start_date' => $data->start_date,
                'end_date' => $data->end_date,
                'title' => $application->isResearch() ? $data->title : null,
                'data_types' => $application->isDataCollection() ? $data->data_types : null,
                'implementation_notes' => $data->implementation_notes,
                'statement_agreed' => $data->statement_agreed,
                'statement_agreed_at' => $data->statement_agreed ? ($completion->statement_agreed_at ?? now()) : null,
            ]);

            $completion->hospitalUnits()->sync($data->hospital_unit_ids);
        } elseif ($data->statement_agreed !== (bool) $completion->statement_agreed) {
            $completion->update([
                'statement_agreed' => $data->statement_agreed,
                'statement_agreed_at' => $data->statement_agreed ? now() : null,
            ]);
        }

        $files = array_filter($files, fn ($file) => $file instanceof UploadedFile);

        if ($files === []) {
            return;
        }

        $requirements = $this->requirementsFor($application)->keyBy('id');
        $current = $completion->currentDocuments()->get()->keyBy('service_requirement_id');

        foreach ($files as $requirementId => $file) {
            /** @var ServiceRequirement|null $requirement */
            $requirement = $requirements->get($requirementId);

            if (! $requirement) {
                throw ValidationException::withMessages([
                    'files.'.$requirementId => 'Persyaratan dokumen tidak ditemukan atau tidak aktif.',
                ]);
            }

            /** @var ActivityCompletionDocument|null $existing */
            $existing = $current->get($requirementId);

            if ($isRevision && (! $existing || ! ($existing->needsRevision() || $existing->isRejected()))) {
                throw ValidationException::withMessages([
                    'files.'.$requirementId => 'Dokumen "'.$requirement->name.'" tidak diminta untuk direvisi.',
                ]);
            }

            $this->storeDocument($application, $completion, $requirement, $file, $existing);
        }
    }

    protected function storeDocument(
        Application $application,
        ActivityCompletion $completion,
        ServiceRequirement $requirement,
        UploadedFile $file,
        ?ActivityCompletionDocument $existing,
    ): ActivityCompletionDocument {
        $this->assertFileAllowed($requirement, $file);

        $disk = config('diklat.completion.disk', 'public');
        $path = $file->store(trim((string) config('diklat.completion.storage_path', 'completions'), '/').'/'.$completion->id, $disk);

        $attributes = [
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize() ?: null,
            'uploaded_by' => Auth::id(),
            'verification_status' => DocumentVerificationStatus::Pending->value,
            'verification_notes' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];

        if ($existing && $completion->status === CompletionStatus::Draft && (int) $completion->version === 0) {
            $this->deleteFile($existing->file_path);
            $existing->update($attributes);
            $document = $existing;
        } else {
            $nextVersion = (int) $completion->documents()
                ->withTrashed()
                ->where('service_requirement_id', $requirement->id)
                ->max('version') + 1;

            $existing?->update(['is_current' => false]);

            $document = ActivityCompletionDocument::query()->create(array_merge($attributes, [
                'activity_completion_id' => $completion->id,
                'service_requirement_id' => $requirement->id,
                'version' => $nextVersion,
                'is_current' => true,
            ]));
        }

        $this->auditService->record(
            $application,
            ApplicationActivityType::CompletionDocumentUploaded,
            'Dokumen pasca kegiatan "'.$requirement->name.'" diunggah (v'.$document->version.').',
            $existing ? ['document_id' => $existing->id, 'version' => $existing->version] : null,
            ['document_id' => $document->id, 'version' => $document->version, 'file' => $document->original_name],
        );

        return $document;
    }

    protected function assertFileAllowed(ServiceRequirement $requirement, UploadedFile $file): void
    {
        $mimes = collect(explode(',', (string) $requirement->allowed_mimes))
            ->map(fn ($mime) => trim(strtolower($mime)))
            ->filter()
            ->all();

        $extension = strtolower((string) $file->getClientOriginalExtension());

        if ($mimes !== [] && ! in_array($extension, $mimes, true)) {
            throw ValidationException::withMessages([
                'files.'.$requirement->id => '"'.$requirement->name.'": format file tidak sesuai. Diizinkan: '.implode(', ', $mimes).'.',
            ]);
        }

        $maxKb = (int) $requirement->max_size_kb;

        if ($maxKb > 0 && $file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                'files.'.$requirement->id => '"'.$requirement->name.'": ukuran file melebihi batas '.$maxKb.' KB.',
            ]);
        }
    }

    protected function assertDataRules(Application $application, ActivityCompletionData $data): void
    {
        $today = now()->endOfDay();
        $errors = [];

        foreach (['start_date', 'end_date'] as $field) {
            if ($data->{$field} && Carbon::parse($data->{$field})->greaterThan($today)) {
                $errors[$field] = 'Tanggal tidak boleh melebihi hari ini.';
            }
        }

        if ($data->start_date && $data->end_date
            && Carbon::parse($data->end_date)->lessThan(Carbon::parse($data->start_date))) {
            $errors['end_date'] = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function assertReadyForSubmit(Application $application, ActivityCompletion $completion): void
    {
        $errors = [];

        foreach ($this->dataIssues($application, $completion) as $index => $issue) {
            $errors['data.'.$index] = $issue;
        }

        if (! $completion->statement_agreed) {
            $errors['statement_agreed'] = 'Anda wajib menyetujui pernyataan penyelesaian kegiatan.';
        }

        $current = $completion->currentDocuments->keyBy('service_requirement_id');

        foreach ($this->requirementsFor($application)->where('is_required', true) as $requirement) {
            if (! $current->has($requirement->id)) {
                $errors['files.'.$requirement->id] = 'Dokumen "'.$requirement->name.'" wajib diunggah.';
            }
        }

        if ($completion->status === CompletionStatus::RevisionRequired) {
            $pendingRevision = $current->filter(
                fn (ActivityCompletionDocument $doc) => $doc->needsRevision() || $doc->isRejected()
            );

            foreach ($pendingRevision as $doc) {
                $errors['files.'.$doc->service_requirement_id] = 'Dokumen "'.($doc->requirement?->name ?? 'Dokumen').'" harus diunggah ulang sesuai catatan revisi.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return list<string>
     */
    protected function dataIssues(Application $application, ActivityCompletion $completion): array
    {
        $issues = [];
        $label = $application->isDataCollection() ? 'Pengambilan Data' : 'Pelaksanaan';

        if (! $completion->start_date) {
            $issues[] = 'Tanggal Mulai '.$label.' belum diisi.';
        }

        if (! $completion->end_date) {
            $issues[] = 'Tanggal Selesai '.$label.' belum diisi.';
        }

        $limit = ($completion->submitted_at ?? now())->copy()->endOfDay();

        if ($completion->start_date && $completion->start_date->greaterThan($limit)) {
            $issues[] = 'Tanggal Mulai '.$label.' melebihi tanggal konfirmasi.';
        }

        if ($completion->end_date && $completion->end_date->greaterThan($limit)) {
            $issues[] = 'Tanggal Selesai '.$label.' melebihi tanggal konfirmasi.';
        }

        if ($completion->start_date && $completion->end_date && $completion->end_date->lessThan($completion->start_date)) {
            $issues[] = 'Tanggal selesai lebih awal dari tanggal mulai.';
        }

        if ($application->isResearch() && blank($completion->title)) {
            $issues[] = 'Judul Penelitian belum diisi.';
        }

        if ($application->isDataCollection() && blank($completion->data_types)) {
            $issues[] = 'Jenis Data yang Diambil belum diisi.';
        }

        $unitCount = $completion->relationLoaded('hospitalUnits')
            ? $completion->hospitalUnits->count()
            : $completion->hospitalUnits()->count();

        if ($unitCount === 0) {
            $issues[] = 'Unit/Instalasi belum dipilih.';
        }

        if (blank($completion->implementation_notes)) {
            $issues[] = 'Keterangan Pelaksanaan belum diisi.';
        }

        return $issues;
    }

    protected function lockForApplicant(string $applicationId): Application
    {
        /** @var Application $application */
        $application = Application::query()->lockForUpdate()->findOrFail($applicationId);

        $application = $this->repository->findApplicationDetailed($application->id);
        $user = Auth::user();

        if (! $user instanceof User || (! $application->isOwnedBy($user) && ! $user->isSuperAdmin())) {
            throw new AuthorizationException('Anda tidak memiliki akses ke permohonan ini.');
        }

        if (! $application->canConfirmCompletion()) {
            throw ValidationException::withMessages([
                'status' => 'Konfirmasi selesai kegiatan tidak dapat diubah pada status saat ini.',
            ]);
        }

        $completion = $application->activityCompletion;

        if ($completion && ! $completion->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'status' => 'Konfirmasi sedang diverifikasi dan tidak dapat diubah.',
            ]);
        }

        return $application;
    }

    protected function ensureCompletion(Application $application): ActivityCompletion
    {
        $completion = $application->activityCompletion;

        if ($completion) {
            return $completion;
        }

        $completion = ActivityCompletion::query()->create([
            'application_id' => $application->id,
            'status' => CompletionStatus::Draft->value,
            'title' => $application->isResearch() ? $application->title : null,
            'version' => 0,
        ]);

        $completion->hospitalUnits()->sync($application->hospitalUnits->pluck('id')->all());

        $this->auditService->record(
            $application,
            ApplicationActivityType::CompletionCreated,
            'Konfirmasi selesai kegiatan dibuat.',
        );

        $application->setRelation('activityCompletion', $completion);

        return $completion;
    }

    protected function assertPermitIssued(Application $application): void
    {
        if (! $application->isPermitIssued() || ! $application->issuedLetter) {
            throw ValidationException::withMessages([
                'status' => 'Surat izin untuk permohonan ini belum diterbitkan.',
            ]);
        }
    }

    protected function assertAwaitingVerification(Application $application): ActivityCompletion
    {
        $completion = $application->activityCompletion;

        if (! $completion || $completion->status !== CompletionStatus::AwaitingVerification
            || $application->status !== ApplicationStatus::AwaitingCompletionVerification) {
            throw ValidationException::withMessages([
                'status' => 'Konfirmasi selesai kegiatan tidak berada pada tahap verifikasi.',
            ]);
        }

        return $completion;
    }

    protected function syncApplicationStatus(Application $application, CompletionStatus $completionStatus): Application
    {
        $newStatus = $completionStatus->applicationStatus();
        $oldStatus = $application->status;

        if ($oldStatus !== $newStatus) {
            $application->update(['status' => $newStatus->value]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::StatusChanged,
                'Status berubah dari '.($oldStatus?->label() ?? '-').' menjadi '.$newStatus->label().'.',
                ['status' => $oldStatus?->value],
                ['status' => $newStatus->value],
            );
        }

        return $application->fresh(['applicant.user', 'service', 'issuedLetter', 'hospitalUnits']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function snapshot(ActivityCompletion $completion): array
    {
        return [
            'start_date' => $completion->start_date?->toDateString(),
            'end_date' => $completion->end_date?->toDateString(),
            'title' => $completion->title,
            'data_types' => $completion->data_types,
            'implementation_notes' => $completion->implementation_notes,
            'statement_agreed' => (bool) $completion->statement_agreed,
            'hospital_units' => $completion->hospitalUnits
                ->map(fn ($unit) => ['id' => $unit->id, 'name' => $unit->name])
                ->values()
                ->all(),
            'documents' => $completion->currentDocuments
                ->map(fn (ActivityCompletionDocument $doc) => [
                    'id' => $doc->id,
                    'requirement' => $doc->requirement?->name,
                    'version' => $doc->version,
                    'original_name' => $doc->original_name,
                ])
                ->values()
                ->all(),
        ];
    }

    protected function deleteFile(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $disk = Storage::disk(config('diklat.completion.disk', 'public'));

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }
}
