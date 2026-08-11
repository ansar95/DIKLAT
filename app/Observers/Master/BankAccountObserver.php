<?php

namespace App\Observers\Master;

use App\Observers\Concerns\BaseObserver;
use App\Models\Master\BankAccount;

class BankAccountObserver extends BaseObserver
{
    public function saved(BankAccount $bankAccount): void
    {
        if (! $bankAccount->is_default) {
            return;
        }

        BankAccount::query()
            ->where('id', '!=', $bankAccount->id)
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }
}
