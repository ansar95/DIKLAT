<?php

namespace App\Actions\Master\BankAccount;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\BankAccountService;

class UpdateBankAccountAction extends BaseAction
{
    public function __construct(
        protected BankAccountService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

