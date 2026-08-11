<?php

namespace App\Actions\Application;

use App\Actions\Concerns\BaseAction;
use App\Services\Application\ApplicationService;

class DeleteApplicationAction extends BaseAction
{
    public function __construct(
        protected ApplicationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->delete((string) ($arguments[0] ?? ''));
    }
}
