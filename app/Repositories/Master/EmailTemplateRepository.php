<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\EmailTemplateRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\EmailTemplate;
use Illuminate\Database\Eloquent\Builder;

class EmailTemplateRepository extends MasterRepository implements EmailTemplateRepositoryInterface
{
    public function __construct(
        EmailTemplate $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['name', 'code', 'subject'];
    }

}
