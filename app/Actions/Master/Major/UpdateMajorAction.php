<?php

namespace App\Actions\Master\Major;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\MajorService;

class UpdateMajorAction extends BaseAction
{
    public function __construct(
        protected MajorService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

