<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\MajorRepository;

class MajorService extends MasterService
{
    public function __construct(
        MajorRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
