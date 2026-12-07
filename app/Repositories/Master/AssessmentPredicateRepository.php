<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\AssessmentPredicateRepositoryInterface;
use App\Models\Master\AssessmentPredicate;
use App\Repositories\Concerns\MasterRepository;

class AssessmentPredicateRepository extends MasterRepository implements AssessmentPredicateRepositoryInterface
{
    public function __construct(
        AssessmentPredicate $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['code', 'name', 'description'];
    }

    protected function sortableColumns(): array
    {
        return [...parent::sortableColumns(), 'min_score', 'max_score'];
    }
}
