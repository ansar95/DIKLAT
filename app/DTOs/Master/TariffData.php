<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class TariffData extends BaseDto
{
    public function __construct(
        public ?string $service_id,
        public string $amount,
        public string $effective_date,
        public bool $is_active,
        public ?string $notes,
        public string $category = 'application',
        public ?string $code = null,
        public ?string $name = null,
        public ?string $bank_account_id = null,
        public ?string $end_date = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            service_id: $data['service_id'] ?? null,
            amount: $data['amount'] ?? '',
            effective_date: $data['effective_date'] ?? '',
            is_active: $data['is_active'] ?? true,
            notes: $data['notes'] ?? null,
            category: $data['category'] ?? 'application',
            code: $data['code'] ?? null,
            name: $data['name'] ?? null,
            bank_account_id: $data['bank_account_id'] ?? null,
            end_date: $data['end_date'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->service_id,
            'category' => $this->category,
            'code' => $this->code,
            'name' => $this->name,
            'amount' => $this->amount,
            'bank_account_id' => $this->bank_account_id,
            'effective_date' => $this->effective_date,
            'end_date' => $this->end_date,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
        ];
    }
}
