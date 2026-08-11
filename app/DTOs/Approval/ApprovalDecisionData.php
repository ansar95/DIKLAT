<?php

namespace App\DTOs\Approval;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\ApprovalDecision;

class ApprovalDecisionData extends BaseDto
{
    public function __construct(
        public readonly ApprovalDecision $decision,
        public readonly ?string $notes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $decision = $data['decision'] instanceof ApprovalDecision
            ? $data['decision']
            : ApprovalDecision::from((string) $data['decision']);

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
