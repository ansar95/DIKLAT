<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\MonitoringAspectRepositoryInterface;
use App\Models\Master\MonitoringAspect;
use App\Repositories\Concerns\MasterRepository;

class MonitoringAspectRepository extends MasterRepository implements MonitoringAspectRepositoryInterface
{
    public function __construct(
        MonitoringAspect $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['code', 'name', 'description'];
    }
}
