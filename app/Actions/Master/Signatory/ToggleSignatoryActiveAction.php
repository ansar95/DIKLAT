<?php

namespace App\Actions\Master\Signatory;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\SignatoryService;

class ToggleSignatoryActiveAction extends BaseAction
{
    public function __construct(
        protected SignatoryService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

