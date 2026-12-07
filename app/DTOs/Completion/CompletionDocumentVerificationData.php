<?php

namespace App\DTOs\Completion;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\DocumentVerificationStatus;

class CompletionDocumentVerificationData extends BaseDto
{
    public function __construct(
        public readonly string $document_id,
        public readonly DocumentVerificationStatus $status,
        public readonly ?string $notes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $status = $data['status'] instanceof DocumentVerificationStatus
            ? $data['status']
            : DocumentVerificationStatus::from((string) $data['status']);

        return new static(
            document_id: (string) $data['document_id'],
            status: $status,
            notes: filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        );
    }

    public function toArray(): array
    {
        return [
            'document_id' => $this->document_id,
            'status' => $this->status->value,
            'notes' => $this->notes,
        ];
    }
}
