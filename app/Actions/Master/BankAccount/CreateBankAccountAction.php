<?php

namespace App\Actions\Master\BankAccount;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\BankAccountService;

class CreateBankAccountAction extends BaseAction
{
    public function __construct(
        protected BankAccountService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

