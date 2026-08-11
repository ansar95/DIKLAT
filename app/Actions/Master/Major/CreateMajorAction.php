<?php

namespace App\Actions\Master\Major;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\MajorService;

class CreateMajorAction extends BaseAction
{
    public function __construct(
        protected MajorService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

