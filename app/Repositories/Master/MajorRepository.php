<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\MajorRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\Major;
use Illuminate\Database\Eloquent\Builder;

class MajorRepository extends MasterRepository implements MajorRepositoryInterface
{
    public function __construct(
        Major $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code'];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        parent::applyCustomFilters($query, array_intersect_key($filters, array_flip(['study_program_id'])));
    }
}
