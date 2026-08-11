<?php

namespace App\Repositories\Master;

use App\Contracts\Repositories\Master\BankAccountRepositoryInterface;
use App\Repositories\Concerns\MasterRepository;
use App\Models\Master\BankAccount;
use Illuminate\Database\Eloquent\Builder;

class BankAccountRepository extends MasterRepository implements BankAccountRepositoryInterface
{
    public function __construct(
        BankAccount $model,
    ) {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return ['bank_name', 'account_number', 'account_holder', 'branch'];
    }

}
