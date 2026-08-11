<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\LetterTemplateRepository;

class LetterTemplateService extends MasterService
{
    public function __construct(
        LetterTemplateRepository $repository,
    ) {
        parent::__construct($repository);
    }

}
