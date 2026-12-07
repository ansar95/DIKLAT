<?php

namespace App\DTOs\Completion;

use App\DTOs\Concerns\BaseDto;

class CompletionDecisionData extends BaseDto
{
    public const APPROVE = 'approve';

    public const REVISION = 'revision';

    public const REJECT = 'reject';

    public function __construct(
        public readonly string $decision,
        public readonly ?string $notes = null,
        public readonly bool $data_revision_required = false,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            decision: (string) $data['decision'],
            notes: filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            data_revision_required: (bool) ($data['data_revision_required'] ?? false),
        );
    }

    public function toArray(): array
    {
        return [
            'decision' => $this->decision,
            'notes' => $this->notes,
            'data_revision_required' => $this->data_revision_required,
        ];
    }
}
