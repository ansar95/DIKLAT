<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\HospitalUnitRepository;

class HospitalUnitService extends MasterService
{
    public function __construct(
        HospitalUnitRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
