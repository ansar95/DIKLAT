<?php

namespace App\DTOs\Payment;

use App\DTOs\Concerns\BaseDto;

class PaymentSubmissionData extends BaseDto
{
    public function __construct(
        public readonly string $transfer_date,
        public readonly string $sender_bank,
        public readonly string $sender_account_name,
        public readonly float $transfer_amount,
        public readonly ?string $notes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            transfer_date: (string) $data['transfer_date'],
            sender_bank: (string) $data['sender_bank'],
            sender_account_name: (string) $data['sender_account_name'],
            transfer_amount: (float) $data['transfer_amount'],
            notes: $data['notes'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'transfer_date' => $this->transfer_date,
            'sender_bank' => $this->sender_bank,
            'sender_account_name' => $this->sender_account_name,
            'transfer_amount' => $this->transfer_amount,
            'notes' => $this->notes,
        ];
    }
}
