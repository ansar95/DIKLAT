<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

class MagangPenempatanData extends BaseDto
{
    public function __construct(
        public string $startDate,
        public string $endDate,
        public string $ruanganId,
        public string $ciId,
        public ?string $notes = null,
        public ?string $changeNote = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            startDate: (string) ($data['start_date'] ?? ''),
            endDate: (string) ($data['end_date'] ?? ''),
            ruanganId: (string) ($data['ruangan_id'] ?? ''),
            ciId: (string) ($data['ci_id'] ?? ''),
            notes: filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            changeNote: filled($data['change_note'] ?? null) ? trim((string) $data['change_note']) : null,
        );
    }

    public function toArray(): array
    {
        return [
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'ruangan_id' => $this->ruanganId,
            'ci_id' => $this->ciId,
            'notes' => $this->notes,
        ];
    }
}
