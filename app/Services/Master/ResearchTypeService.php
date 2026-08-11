<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\ResearchTypeRepository;

class ResearchTypeService extends MasterService
{
    public function __construct(
        ResearchTypeRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
