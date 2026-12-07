<?php

namespace App\Services\Master;

use App\Models\Magang\MagangPenempatan;
use App\Repositories\Master\ClinicalInstructorRepository;
use App\Services\Concerns\MasterService;
use Illuminate\Validation\ValidationException;

class ClinicalInstructorService extends MasterService
{
    public function __construct(
        ClinicalInstructorRepository $repository,
    ) {
        parent::__construct($repository);
    }

    /**
     * CI yang sudah tercatat pada penempatan tidak dihapus agar histori tetap utuh; cukup dinonaktifkan.
     */
    public function delete(string $id): bool
    {
        if (MagangPenempatan::query()->where('ci_id', $id)->exists()) {
            throw ValidationException::withMessages([
                'delete' => 'CI tidak dapat dihapus karena sudah digunakan pada penempatan magang. Nonaktifkan CI agar tidak dapat dipilih lagi.',
            ]);
        }

        return parent::delete($id);
    }

    protected function prepare(array $data, ?string $id = null): array
    {
        foreach (['identity_number', 'hospital_unit_id', 'position', 'phone', 'email'] as $field) {
            if (array_key_exists($field, $data) && blank($data[$field])) {
                $data[$field] = null;
            }
        }

        return $data;
    }
}
