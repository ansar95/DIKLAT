<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class TariffData extends BaseDto
{
    public function __construct(
        public string $service_id,
        public string $amount,
        public string $effective_date,
        public bool $is_active,
        public ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            service_id: $data['service_id'] ?? '',
            amount: $data['amount'] ?? '',
            effective_date: $data['effective_date'] ?? '',
            is_active: $data['is_active'] ?? true,
            notes: $data['notes'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->service_id,
            'amount' => $this->amount,
            'effective_date' => $this->effective_date,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
        ];
    }
}
