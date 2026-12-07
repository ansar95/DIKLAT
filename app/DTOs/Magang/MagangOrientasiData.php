<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Data jadwal orientasi magang (tanpa data CI/penempatan).
 */
class MagangOrientasiData extends BaseDto
{
    public function __construct(
        public readonly string $title,
        public readonly string $date,
        public readonly string $startTime,
        public readonly string $endTime,
        public readonly string $location,
        public readonly ?string $notes,
        public readonly ?string $changeNote = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $clean = fn (string $key) => ($value = trim((string) ($data[$key] ?? ''))) !== '' ? $value : null;

        return new static(
            title: (string) $clean('title'),
            date: (string) $clean('date'),
            startTime: substr((string) $clean('start_time'), 0, 5),
            endTime: substr((string) $clean('end_time'), 0, 5),
            location: (string) $clean('location'),
            notes: $clean('notes'),
            changeNote: $clean('change_note'),
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'date' => $this->date,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'location' => $this->location,
            'notes' => $this->notes,
        ];
    }
}
