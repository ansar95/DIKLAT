<?php

namespace App\Actions\Master\BankAccount;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\BankAccountService;

class ToggleBankAccountActiveAction extends BaseAction
{
    public function __construct(
        protected BankAccountService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

