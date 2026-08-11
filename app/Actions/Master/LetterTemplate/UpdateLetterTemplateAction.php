<?php

namespace App\Actions\Master\LetterTemplate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\LetterTemplateService;

class UpdateLetterTemplateAction extends BaseAction
{
    public function __construct(
        protected LetterTemplateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

