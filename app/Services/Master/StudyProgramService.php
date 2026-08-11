<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\StudyProgramRepository;

class StudyProgramService extends MasterService
{
    public function __construct(
        StudyProgramRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
