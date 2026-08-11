<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\SignatoryRepository;

class SignatoryService extends MasterService
{
    public function __construct(
        SignatoryRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
