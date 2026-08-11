<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\StudyProgramRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\StudyProgram;
use Illuminate\Database\Eloquent\Builder;

class StudyProgramRepository extends MasterRepository implements StudyProgramRepositoryInterface
{
    public function __construct(
        StudyProgram $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code'];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        parent::applyCustomFilters($query, array_intersect_key($filters, array_flip(['campus_id'])));
    }
}
