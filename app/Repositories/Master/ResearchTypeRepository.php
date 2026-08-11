<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\ResearchTypeRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\ResearchType;
use Illuminate\Database\Eloquent\Builder;

class ResearchTypeRepository extends MasterRepository implements ResearchTypeRepositoryInterface
{
    public function __construct(
        ResearchType $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code', 'description'];
    }

}
