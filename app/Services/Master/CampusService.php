<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\CampusRepository;

class CampusService extends MasterService
{
    public function __construct(
        CampusRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
