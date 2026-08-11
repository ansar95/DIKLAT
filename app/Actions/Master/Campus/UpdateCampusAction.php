<?php

namespace App\Actions\Master\Campus;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\CampusService;

class UpdateCampusAction extends BaseAction
{
    public function __construct(
        protected CampusService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

