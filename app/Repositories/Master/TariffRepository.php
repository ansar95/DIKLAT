<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\TariffRepositoryInterface;
use App\Models\Master\Tariff;
use App\Repositories\Concerns\MasterRepository;
use Illuminate\Database\Eloquent\Builder;

class TariffRepository extends MasterRepository implements TariffRepositoryInterface
{
    public function __construct(
        Tariff $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['service.name', 'service.code', 'notes', 'name', 'code'];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        parent::applyCustomFilters($query, array_intersect_key($filters, array_flip(['service_id', 'category'])));
    }
}
