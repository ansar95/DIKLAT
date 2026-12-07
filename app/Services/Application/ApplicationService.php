<?php

namespace App\Services\Application;

use App\DTOs\Application\ApplicationData;
use App\Events\Application\ApplicationCreated;
use App\Events\Application\ApplicationSubmitted;
use App\Events\Application\ApplicationUpdated;
use App\Models\Application;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\User;
use App\Repositories\ApplicationRepository;
use App\Services\Concerns\MasterService;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ApplicationService extends MasterService
{
    public function __construct(
        ApplicationRepository $repository,
        protected ApplicationAuditService $auditService,
        protected RegistrationNumberGenerator $registrationNumberGenerator,
    ) {
        parent::__construct($repository);
    }

    public function list(array $params = []): LengthAwarePaginator
    {
        $params = $this->scopeParamsForCurrentUser($params);
        $params['with'] = [
            'applicant',
            'service',
            'hospitalUnits',
        ];

        return parent::list($params);
    }

    public function find(string $id): Model
    {
        $application = $this->repository->findDetailed($id);
        $this->assertAccessibleByCurrentUser($application);

        return $application;
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     */
    public function saveDraft(ApplicationData $data, array $documents = [], ?string $id = null): Application
    {
        return DB::transaction(function () use ($data, $documents, $id) {
            if ($id) {
                /** @var Application $application */
                $application = $this->repository->findOrFail($id);
                $this->assertAccessibleByCurrentUser($application);

                if (! $application->isDraft()) {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya pengajuan berstatus Draft yang dapat diubah.',
                    ]);
                }

                $before = $this->snapshot($application);
                $application = $this->persist($application, $data, $documents, isNew: false);
                $after = $this->snapshot($application);

                $this->auditService->record(
                    $application,
                    ApplicationActivityType::DraftUpdated,
                    'Draft pengajuan diperbarui.',
                    $before,
                    $after,
                );

                event(new ApplicationUpdated($application, $before, $after));

                return $application;
            }

            $application = $this->persist(null, $data, $documents, isNew: true);

            $this->auditService->record(
                $application,
                ApplicationActivityType::Created,
                'Pengajuan baru dibuat sebagai draft.',
                null,
                $this->snapshot($application),
            );

            $this->auditService->record(
                $application,
                ApplicationActivityType::DraftSaved,
                'Draft pengajuan disimpan.',
            );

            event(new ApplicationCreated($application));

            return $application;
        });
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     */
    public function saveAndSubmit(ApplicationData $data, array $documents = [], ?string $id = null): Application
    {
        return DB::transaction(function () use ($data, $documents, $id) {
            $application = $this->saveDraft($data, $documents, $id);

            return $this->submit($application->id);
        });
    }

    public function submit(string $id): Application
    {
        return DB::transaction(function () use ($id) {
            /** @var Application $application */
            $application = $this->repository->findDetailed($id);
            $this->assertAccessibleByCurrentUser($application);

            if (! $application->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah dikirim sebelumnya.',
                ]);
            }

            $this->assertReadyForSubmit($application);

            /** @var Service $service */
            $service = $application->service;
            $number = $this->registrationNumberGenerator->generate($service);

            $before = $this->snapshot($application);

            /** @var Application $updated */
            $updated = $this->repository->update($application->id, [
                'registration_number' => $number,
                'status' => ApplicationStatus::AwaitingVerification->value,
                'submitted_at' => now(),
                'sla_due_at' => now()->addDays((int) ($service->sla_days ?: 7)),
            ]);

            $updated = $updated->fresh([
                'applicant',
                'service',
                'hospitalUnits',
                'members',
                'documents.requirement',
            ]);

            $this->auditService->record(
                $updated,
                ApplicationActivityType::Submitted,
                'Pengajuan dikirim dengan nomor registrasi '.$number.'.',
                $before,
                $this->snapshot($updated),
            );

            event(new ApplicationSubmitted($updated));

            return $updated;
        });
    }

    public function delete(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            /** @var Application $application */
            $application = $this->repository->findOrFail($id);
            $this->assertAccessibleByCurrentUser($application);

            if (! $application->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya draft yang dapat dihapus pada tahap ini.',
                ]);
            }

            $this->auditService->record(
                $application,
                ApplicationActivityType::Deleted,
                'Pengajuan dihapus (soft delete).',
                $this->snapshot($application),
            );

            return $this->repository->delete($id);
        });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Application>
     */
    public function forExport(array $params = []): Collection
    {
        return $this->repository->exportQuery($this->scopeParamsForCurrentUser($params));
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     */
    protected function persist(?Application $application, ApplicationData $data, array $documents, bool $isNew): Application
    {
        $service = Service::query()->findOrFail($data->service_id);
        $type = ApplicationType::from($data->type);

        if ($type->serviceCode() !== strtoupper((string) $service->code)) {
            throw ValidationException::withMessages([
                'service_id' => 'Jenis layanan tidak sesuai dengan data layanan yang dipilih.',
            ]);
        }

        $payload = array_merge($data->toArray(), [
            'status' => ApplicationStatus::Draft->value,
        ]);
        $payload['applicant_id'] = $this->resolveApplicantIdForCurrentUser($data->applicant_id);

        if ($isNew) {
            $payload['created_by'] = Auth::id();
            /** @var Application $application */
            $application = $this->repository->create($payload);
        } else {
            /** @var Application $application */
            $application = $this->repository->update($application->id, $payload);
        }

        $application->hospitalUnits()->sync($data->hospital_unit_ids);
        $this->syncMembers($application, $data->members);
        $this->syncDocuments($application, $documents);

        return $application->fresh([
            'applicant',
            'service',
            'hospitalUnits',
            'members',
            'documents.requirement',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $members
     */
    protected function syncMembers(Application $application, array $members): void
    {
        $application->members()->delete();

        foreach (array_values($members) as $index => $member) {
            if (blank($member['name'] ?? null)) {
                continue;
            }

            $application->members()->create([
                'name' => (string) $member['name'],
                'nim' => $member['nim'] ?? null,
                'study_program_id' => $member['study_program_id'] ?? null,
                'major_id' => $member['major_id'] ?? null,
                'email' => $member['email'] ?? null,
                'phone' => $member['phone'] ?? null,
                'is_leader' => (bool) ($member['is_leader'] ?? false),
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @param  array<string, UploadedFile|array{file?: mixed, document_number?: ?string}|null>  $documents
     */
    protected function syncDocuments(Application $application, array $documents): void
    {
        foreach ($documents as $requirementId => $payload) {
            $file = null;
            $documentNumber = null;

            if ($payload instanceof UploadedFile) {
                $file = $payload;
            } elseif (is_array($payload)) {
                $candidate = $payload['file'] ?? null;
                $file = $candidate instanceof UploadedFile ? $candidate : null;
                $rawNumber = $payload['document_number'] ?? null;
                $documentNumber = filled($rawNumber) ? trim((string) $rawNumber) : null;
            } else {
                continue;
            }

            /** @var ServiceRequirement $requirement */
            $requirement = ServiceRequirement::query()
                ->whereKey($requirementId)
                ->where('service_id', $application->service_id)
                ->forApplication()
                ->firstOrFail();

            $existing = $application->documents()
                ->where('service_requirement_id', $requirement->id)
                ->first();

            if (! $file) {
                if ($existing && array_key_exists('document_number', is_array($payload) ? $payload : [])) {
                    $existing->update([
                        'document_number' => $documentNumber,
                    ]);
                }

                continue;
            }

            $path = $file->store('applications/'.$application->id, 'public');

            if ($existing) {
                $this->deleteDocumentFile($existing->file_path);
                $existing->update([
                    'document_number' => $documentNumber,
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize() ?: null,
                    'uploaded_by' => Auth::id(),
                ]);

                $this->auditService->record(
                    $application,
                    ApplicationActivityType::DocumentReplaced,
                    'Dokumen "'.$requirement->name.'" diganti.',
                );

                continue;
            }

            $application->documents()->create([
                'service_requirement_id' => $requirement->id,
                'document_number' => $documentNumber,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize() ?: null,
                'uploaded_by' => Auth::id(),
            ]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::DocumentUploaded,
                'Dokumen "'.$requirement->name.'" diunggah.',
            );
        }
    }

    protected function assertReadyForSubmit(Application $application): void
    {
        $errors = [];

        if (blank($application->applicant_id)) {
            $errors['applicant_id'] = 'Pemohon wajib dipilih.';
        }

        if (blank($application->title)) {
            $errors['title'] = 'Judul / tujuan pengajuan wajib diisi.';
        }

        if (blank($application->start_date) || blank($application->end_date)) {
            $errors['start_date'] = 'Tanggal mulai dan selesai wajib diisi.';
        } elseif ($application->end_date->lt($application->start_date)) {
            $errors['end_date'] = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
        }

        if ($application->hospitalUnits->isEmpty()) {
            $errors['hospital_unit_ids'] = 'Minimal satu unit tujuan harus dipilih.';
        }

        $required = ServiceRequirement::query()
            ->where('service_id', $application->service_id)
            ->forApplication()
            ->active()
            ->where('is_required', true)
            ->get(['id', 'name']);

        $documentsByRequirement = $application->documents->keyBy('service_requirement_id');

        foreach ($required as $requirement) {
            $document = $documentsByRequirement->get($requirement->id);

            if (! $document) {
                $errors['documents.'.$requirement->id] = 'Dokumen wajib "'.$requirement->name.'" belum diunggah.';

                continue;
            }

            if (blank($document->document_number)) {
                $errors['documentNumbers.'.$requirement->id] = 'Nomor surat/dokumen untuk "'.$requirement->name.'" wajib diisi.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function deleteDocumentFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function snapshot(Application $application): array
    {
        return [
            'registration_number' => $application->registration_number,
            'applicant_id' => $application->applicant_id,
            'service_id' => $application->service_id,
            'type' => $application->type?->value,
            'status' => $application->status?->value,
            'title' => $application->title,
            'start_date' => $application->start_date?->toDateString(),
            'end_date' => $application->end_date?->toDateString(),
            'form_data' => $application->form_data,
            'hospital_unit_ids' => $application->hospitalUnits->pluck('id')->values()->all(),
            'submitted_at' => $application->submitted_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function scopeParamsForCurrentUser(array $params): array
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isPemohon()) {
            return $params;
        }

        $params['filters'] = $params['filters'] ?? [];
        $params['filters']['owned_by_user_id'] = $user->id;

        return $params;
    }

    protected function assertAccessibleByCurrentUser(Application $application): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isPemohon()) {
            return;
        }

        if (! $application->isOwnedBy($user)) {
            abort(404);
        }
    }

    protected function resolveApplicantIdForCurrentUser(string $applicantId): string
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isPemohon()) {
            return $applicantId;
        }

        $ownApplicantId = $user->applicant?->id;

        if (blank($ownApplicantId)) {
            throw ValidationException::withMessages([
                'applicant_id' => 'Profil pemohon belum terhubung ke akun Anda.',
            ]);
        }

        if ((string) $applicantId !== '' && (string) $applicantId !== (string) $ownApplicantId) {
            throw ValidationException::withMessages([
                'applicant_id' => 'Anda hanya dapat membuat pengajuan atas nama sendiri.',
            ]);
        }

        return (string) $ownApplicantId;
    }
}
