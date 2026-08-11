<?php

namespace App\Services\Applicant;

use App\DTOs\Applicant\ApplicantData;
use App\Events\Applicant\ApplicantCreated;
use App\Events\Applicant\ApplicantUpdated;
use App\Models\Applicant;
use App\Repositories\ApplicantRepository;
use App\Services\Concerns\MasterService;
use App\Support\Enums\ApplicantActivityType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApplicantService extends MasterService
{
    public function __construct(
        ApplicantRepository $repository,
        protected ApplicantAuditService $auditService,
    ) {
        parent::__construct($repository);
    }

    public function list(array $params = []): LengthAwarePaginator
    {
        $params['with'] = [
            'campus',
            'educationLevel',
            'studyProgram',
            'major',
        ];

        return parent::list($params);
    }

    public function find(string $id): Model
    {
        return $this->repository->findDetailed($id);
    }

    public function createFromDto(ApplicantData $data, ?UploadedFile $photo = null): Applicant
    {
        return DB::transaction(function () use ($data, $photo) {
            $payload = $data->toArray();

            if ($photo) {
                $payload['photo_path'] = $this->storePhoto($photo);
            }

            /** @var Applicant $applicant */
            $applicant = $this->repository->create($payload);

            $this->auditService->record(
                $applicant,
                ApplicantActivityType::Created,
                'Pemohon baru ditambahkan ke sistem.',
                null,
                $this->snapshot($applicant),
            );

            if ($photo) {
                $this->auditService->record(
                    $applicant,
                    ApplicantActivityType::PhotoUploaded,
                    'Pas foto diunggah saat registrasi.',
                );
            }

            event(new ApplicantCreated($applicant));

            return $applicant->fresh([
                'campus',
                'educationLevel',
                'studyProgram',
                'major',
            ]);
        });
    }

    public function updateFromDto(string $id, ApplicantData $data, ?UploadedFile $photo = null, bool $removePhoto = false): Applicant
    {
        return DB::transaction(function () use ($id, $data, $photo, $removePhoto) {
            /** @var Applicant $applicant */
            $applicant = $this->repository->findOrFail($id);
            $before = $this->snapshot($applicant);
            $payload = $data->toArray();

            if ($removePhoto && $applicant->photo_path) {
                $this->deletePhotoFile($applicant->photo_path);
                $payload['photo_path'] = null;
            }

            if ($photo) {
                if ($applicant->photo_path) {
                    $this->deletePhotoFile($applicant->photo_path);
                }
                $payload['photo_path'] = $this->storePhoto($photo);
            } else {
                unset($payload['photo_path']);
            }

            /** @var Applicant $updated */
            $updated = $this->repository->update($id, $payload);
            $after = $this->snapshot($updated);

            $this->auditService->record(
                $updated,
                ApplicantActivityType::Updated,
                'Data pemohon diperbarui.',
                $before,
                $after,
            );

            if (($before['email'] ?? null) !== ($after['email'] ?? null)) {
                $this->auditService->record(
                    $updated,
                    ApplicantActivityType::EmailChanged,
                    'Email diubah dari '.$before['email'].' menjadi '.$after['email'].'.',
                    ['email' => $before['email']],
                    ['email' => $after['email']],
                );
            }

            if (($before['phone'] ?? null) !== ($after['phone'] ?? null)) {
                $this->auditService->record(
                    $updated,
                    ApplicantActivityType::PhoneChanged,
                    'Nomor HP diubah dari '.$before['phone'].' menjadi '.$after['phone'].'.',
                    ['phone' => $before['phone']],
                    ['phone' => $after['phone']],
                );
            }

            if ($photo) {
                $this->auditService->record(
                    $updated,
                    ApplicantActivityType::PhotoUploaded,
                    'Pas foto diperbarui.',
                );
            }

            if ($removePhoto && ! $photo) {
                $this->auditService->record(
                    $updated,
                    ApplicantActivityType::PhotoRemoved,
                    'Pas foto dihapus.',
                );
            }

            event(new ApplicantUpdated($updated, $before, $after));

            return $updated->fresh([
                'campus',
                'educationLevel',
                'studyProgram',
                'major',
            ]);
        });
    }

    public function delete(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            /** @var Applicant $applicant */
            $applicant = $this->repository->findOrFail($id);

            $this->auditService->record(
                $applicant,
                ApplicantActivityType::Deleted,
                'Pemohon dihapus (soft delete).',
                $this->snapshot($applicant),
            );

            return $this->repository->delete($id);
        });
    }

    public function toggleActive(string $id): Model
    {
        return DB::transaction(function () use ($id) {
            /** @var Applicant $applicant */
            $applicant = $this->repository->toggleActive($id);

            $this->auditService->record(
                $applicant,
                $applicant->is_active
                    ? ApplicantActivityType::Activated
                    : ApplicantActivityType::Deactivated,
                $applicant->is_active
                    ? 'Status pemohon diaktifkan.'
                    : 'Status pemohon dinonaktifkan.',
            );

            return $applicant;
        });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Applicant>
     */
    public function forExport(array $params = []): Collection
    {
        return $this->repository->exportQuery($params);
    }

    protected function storePhoto(UploadedFile $photo): string
    {
        return $photo->store('applicants/photos', 'public');
    }

    protected function deletePhotoFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function snapshot(Applicant $applicant): array
    {
        return [
            'full_name' => $applicant->full_name,
            'birth_place' => $applicant->birth_place,
            'birth_date' => $applicant->birth_date?->toDateString(),
            'gender' => $applicant->gender?->value,
            'domicile_address' => $applicant->domicile_address,
            'identity_address' => $applicant->identity_address,
            'campus_id' => $applicant->campus_id,
            'education_level_id' => $applicant->education_level_id,
            'study_program_id' => $applicant->study_program_id,
            'major_id' => $applicant->major_id,
            'email' => $applicant->email,
            'phone' => $applicant->phone,
            'photo_path' => $applicant->photo_path,
            'is_active' => $applicant->is_active,
            'internal_notes' => $applicant->internal_notes,
        ];
    }
}
