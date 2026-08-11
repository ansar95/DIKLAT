<?php

namespace App\DTOs\Verification;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\DocumentVerificationStatus;

class DocumentVerificationData extends BaseDto
{
    public function __construct(
        public readonly string $document_id,
        public readonly string $status,
        public readonly ?string $notes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $status = $data['status'] instanceof DocumentVerificationStatus
            ? $data['status']->value
            : (string) $data['status'];

        return new static(
            document_id: (string) $data['document_id'],
            status: $status,
            notes: $data['notes'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'document_id' => $this->document_id,
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
