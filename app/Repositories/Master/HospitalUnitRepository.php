<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\HospitalUnitRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\HospitalUnit;
use Illuminate\Database\Eloquent\Builder;

class HospitalUnitRepository extends MasterRepository implements HospitalUnitRepositoryInterface
{
    public function __construct(
        HospitalUnit $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code', 'description'];
    }

}
