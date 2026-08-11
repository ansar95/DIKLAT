<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\Services\User\UserService;

class ToggleUserActiveAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->toggleActive((string) ($arguments[0] ?? ''));
    }
}
