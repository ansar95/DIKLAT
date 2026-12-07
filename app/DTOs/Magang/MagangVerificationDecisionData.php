<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Keputusan verifikasi (data, dokumen, atau pendaftaran) beserta catatannya.
 */
class MagangVerificationDecisionData extends BaseDto
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return new static(
            status: (string) ($data['status'] ?? ''),
            notes: $notes !== '' ? $notes : null,
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
