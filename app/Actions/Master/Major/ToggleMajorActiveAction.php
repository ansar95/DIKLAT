<?php

namespace App\Actions\Master\Major;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\MajorService;

class ToggleMajorActiveAction extends BaseAction
{
    public function __construct(
        protected MajorService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

