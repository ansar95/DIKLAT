<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\LetterTemplateRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\LetterTemplate;
use Illuminate\Database\Eloquent\Builder;

class LetterTemplateRepository extends MasterRepository implements LetterTemplateRepositoryInterface
{
    public function __construct(
        LetterTemplate $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'body', 'version'];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        parent::applyCustomFilters($query, array_intersect_key($filters, array_flip(['service_id'])));
    }
}
