<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\EducationLevelRepository;

class EducationLevelService extends MasterService
{
    public function __construct(
        EducationLevelRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
