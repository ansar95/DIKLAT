<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\EmailTemplateRepository;

class EmailTemplateService extends MasterService
{
    public function __construct(
        EmailTemplateRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
