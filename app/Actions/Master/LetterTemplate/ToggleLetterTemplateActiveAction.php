<?php

namespace App\Actions\Master\LetterTemplate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\LetterTemplateService;

class ToggleLetterTemplateActiveAction extends BaseAction
{
    public function __construct(
        protected LetterTemplateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

