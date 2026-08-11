<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class BankAccountData extends BaseDto
{
    public function __construct(
        public string $bank_name,
        public string $account_number,
        public string $account_holder,
        public ?string $branch,
        public bool $is_default,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            bank_name: $data['bank_name'] ?? '',
            account_number: $data['account_number'] ?? '',
            account_holder: $data['account_holder'] ?? '',
            branch: $data['branch'] ?? null,
            is_default: $data['is_default'] ?? true,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
            'branch' => $this->branch,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
        ];
    }
}
