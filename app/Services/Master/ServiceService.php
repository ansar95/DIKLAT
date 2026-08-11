<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\ServiceRepository;

class ServiceService extends MasterService
{
    public function __construct(
        ServiceRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
