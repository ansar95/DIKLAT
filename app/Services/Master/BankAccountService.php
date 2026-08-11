<?php

namespace App\Services\Master;

use App\Services\Concerns\MasterService;
use App\Repositories\Master\BankAccountRepository;
use App\Models\Master\BankAccount;

class BankAccountService extends MasterService
{
    public function __construct(
        BankAccountRepository $repository,
    ) {
        parent::__construct($repository);
    }

    protected function prepare(array $data, ?string $id = null): array
    {
        if (! empty($data['is_default'])) {
            $this->clearOtherDefaults($id);
        }

        return $data;
    }

    protected function clearOtherDefaults(?string $exceptId = null): void
    {
        $query = BankAccount::query()->where('is_default', true);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        $query->update(['is_default' => false]);
    }
}
