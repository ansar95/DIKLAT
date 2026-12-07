<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\ServiceRequirementRepositoryInterface;
use App\Models\Master\ServiceRequirement;
use App\Repositories\Concerns\MasterRepository;
use Illuminate\Database\Eloquent\Builder;

class ServiceRequirementRepository extends MasterRepository implements ServiceRequirementRepositoryInterface
{
    public function __construct(
        ServiceRequirement $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code', 'notes'];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        parent::applyCustomFilters($query, array_intersect_key($filters, array_flip(['service_id', 'category'])));
    }
}
