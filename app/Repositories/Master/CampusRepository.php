<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\CampusRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\Campus;
use Illuminate\Database\Eloquent\Builder;

class CampusRepository extends MasterRepository implements CampusRepositoryInterface
{
    public function __construct(
        Campus $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'abbreviation', 'city'];
    }

}
