<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\ServiceRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\Service as ServiceModel;
use Illuminate\Database\Eloquent\Builder;

class ServiceRepository extends MasterRepository implements ServiceRepositoryInterface
{
    public function __construct(
        ServiceModel $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code', 'description'];
    }

}
