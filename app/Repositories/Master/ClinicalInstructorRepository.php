<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\ClinicalInstructorRepositoryInterface;
use App\Models\Master\ClinicalInstructor;
use App\Repositories\Concerns\MasterRepository;

class ClinicalInstructorRepository extends MasterRepository implements ClinicalInstructorRepositoryInterface
{
    public function __construct(
        ClinicalInstructor $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'identity_number', 'position', 'phone', 'email'];
    }
}
