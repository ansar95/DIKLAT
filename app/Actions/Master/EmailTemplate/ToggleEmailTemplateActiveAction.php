<?php

namespace App\Actions\Master\EmailTemplate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\EmailTemplateService;

class ToggleEmailTemplateActiveAction extends BaseAction
{
    public function __construct(
        protected EmailTemplateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

