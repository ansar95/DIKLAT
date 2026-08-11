<?php

namespace App\Actions\Master\EmailTemplate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\EmailTemplateService;

class CreateEmailTemplateAction extends BaseAction
{
    public function __construct(
        protected EmailTemplateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

