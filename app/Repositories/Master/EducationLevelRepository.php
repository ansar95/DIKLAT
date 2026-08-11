<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\EducationLevelRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\EducationLevel;
use Illuminate\Database\Eloquent\Builder;

class EducationLevelRepository extends MasterRepository implements EducationLevelRepositoryInterface
{
    public function __construct(
        EducationLevel $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code'];
    }

}
