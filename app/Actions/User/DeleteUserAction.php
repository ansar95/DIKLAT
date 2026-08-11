<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\Services\User\UserService;

class DeleteUserAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->delete((string) ($arguments[0] ?? ''));
    }
}
