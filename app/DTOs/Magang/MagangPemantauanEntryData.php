<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

class MagangPemantauanEntryData extends BaseDto
{
    /**
     * @param  array<string, string|null>  $values  Nilai per kode aspek.
     * @param  array<string, string|null>  $valueNotes  Catatan per kode aspek.
     */
    public function __construct(
        public string $monitoringDate,
        public array $values = [],
        public array $valueNotes = [],
        public ?string $resultNotes = null,
        public ?string $followUp = null,
        public bool $needsFollowUp = false,
    ) {}

    public static function fromArray(array $data): static
    {
        $clean = fn ($value) => filled($value) ? trim((string) $value) : null;

        return new self(
            monitoringDate: (string) ($data['monitoring_date'] ?? ''),
            values: array_map($clean, (array) ($data['values'] ?? [])),
            valueNotes: array_map($clean, (array) ($data['value_notes'] ?? [])),
            resultNotes: $clean($data['result_notes'] ?? null),
            followUp: $clean($data['follow_up'] ?? null),
            needsFollowUp: (bool) ($data['needs_follow_up'] ?? false),
        );
    }

    public function toArray(): array
    {
        return [
            'monitoring_date' => $this->monitoringDate,
            'values' => $this->values,
            'value_notes' => $this->valueNotes,
            'result_notes' => $this->resultNotes,
            'follow_up' => $this->followUp,
            'needs_follow_up' => $this->needsFollowUp,
        ];
    }
}
