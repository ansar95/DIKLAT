<?php

namespace App\Actions\Master\Signatory;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\SignatoryService;

class UpdateSignatoryAction extends BaseAction
{
    public function __construct(
        protected SignatoryService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

