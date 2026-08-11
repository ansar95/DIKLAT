<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\ServiceRequirementRepository;

class ServiceRequirementService extends MasterService
{
    public function __construct(
        ServiceRequirementRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
