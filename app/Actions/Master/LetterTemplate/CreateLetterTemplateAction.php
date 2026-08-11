<?php

namespace App\Actions\Master\LetterTemplate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\LetterTemplateService;

class CreateLetterTemplateAction extends BaseAction
{
    public function __construct(
        protected LetterTemplateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

