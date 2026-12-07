<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

class MagangSuratMasukData extends BaseDto
{
    public function __construct(
        public readonly string $letter_number,
        public readonly string $letter_date,
        public readonly string $received_date,
        public readonly string $campus_id,
        public readonly string $subject,
        public readonly ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            letter_number: trim((string) ($data['letter_number'] ?? '')),
            letter_date: (string) ($data['letter_date'] ?? ''),
            received_date: (string) ($data['received_date'] ?? ''),
            campus_id: (string) ($data['campus_id'] ?? ''),
            subject: trim((string) ($data['subject'] ?? '')),
            notes: filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        );
    }

    public function toArray(): array
    {
        return [
            'letter_number' => $this->letter_number,
            'letter_date' => $this->letter_date,
            'received_date' => $this->received_date,
            'campus_id' => $this->campus_id,
            'subject' => $this->subject,
            'notes' => $this->notes,
        ];
    }
}
