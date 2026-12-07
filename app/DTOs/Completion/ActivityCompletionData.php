<?php

namespace App\DTOs\Completion;

use App\DTOs\Concerns\BaseDto;

class ActivityCompletionData extends BaseDto
{
    /**
     * @param  list<string>  $hospital_unit_ids
     */
    public function __construct(
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly ?string $title,
        public readonly array $hospital_unit_ids,
        public readonly ?string $data_types,
        public readonly ?string $implementation_notes,
        public readonly bool $statement_agreed,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            start_date: filled($data['start_date'] ?? null) ? (string) $data['start_date'] : null,
            end_date: filled($data['end_date'] ?? null) ? (string) $data['end_date'] : null,
            title: filled($data['title'] ?? null) ? trim((string) $data['title']) : null,
            hospital_unit_ids: array_values(array_unique(array_filter(
                array_map('strval', (array) ($data['hospital_unit_ids'] ?? [])),
            ))),
            data_types: filled($data['data_types'] ?? null) ? trim((string) $data['data_types']) : null,
            implementation_notes: filled($data['implementation_notes'] ?? null) ? trim((string) $data['implementation_notes']) : null,
            statement_agreed: (bool) ($data['statement_agreed'] ?? false),
        );
    }

    public function toArray(): array
    {
        return [
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'title' => $this->title,
            'hospital_unit_ids' => $this->hospital_unit_ids,
            'data_types' => $this->data_types,
            'implementation_notes' => $this->implementation_notes,
            'statement_agreed' => $this->statement_agreed,
        ];
    }
}
