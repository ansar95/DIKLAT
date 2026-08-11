<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\Services\User\UserService;

class ResetUserPasswordAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $plainPassword] = [$arguments[0] ?? null, $arguments[1] ?? null];

        return $this->service->resetPassword(
            (string) $id,
            is_string($plainPassword) ? $plainPassword : null,
        );
    }
}
