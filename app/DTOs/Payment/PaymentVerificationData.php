<?php

namespace App\DTOs\Payment;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\PaymentVerificationDecision;

class PaymentVerificationData extends BaseDto
{
    public function __construct(
        public readonly PaymentVerificationDecision $decision,
        public readonly ?string $notes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $decision = $data['decision'] instanceof PaymentVerificationDecision
            ? $data['decision']
            : PaymentVerificationDecision::from((string) $data['decision']);

        return new static(
            decision: $decision,
            notes: $data['notes'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'decision' => $this->decision->value,
            'notes' => $this->notes,
        ];
    }
}
