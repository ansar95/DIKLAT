<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\SignatoryRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\Signatory;
use Illuminate\Database\Eloquent\Builder;

class SignatoryRepository extends MasterRepository implements SignatoryRepositoryInterface
{
    public function __construct(
        Signatory $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'nip', 'position'];
    }

}
