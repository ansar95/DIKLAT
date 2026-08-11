<?php

namespace App\DTOs\Application;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\ApplicationType;

class ApplicationData extends BaseDto
{
    /**
     * @param  list<string>  $hospital_unit_ids
     * @param  list<array<string, mixed>>  $members
     * @param  array<string, mixed>  $form_data
     */
    public function __construct(
        public readonly string $applicant_id,
        public readonly string $service_id,
        public readonly string $type,
        public readonly string $title,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly array $hospital_unit_ids,
        public readonly array $form_data,
        public readonly array $members = [],
    ) {}

    public static function fromArray(array $data): static
    {
        $type = $data['type'] instanceof ApplicationType
            ? $data['type']->value
            : (string) $data['type'];

        return new static(
            applicant_id: (string) $data['applicant_id'],
            service_id: (string) $data['service_id'],
            type: $type,
            title: (string) $data['title'],
            start_date: $data['start_date'] ?? null,
            end_date: $data['end_date'] ?? null,
            hospital_unit_ids: array_values(array_filter($data['hospital_unit_ids'] ?? [])),
            form_data: is_array($data['form_data'] ?? null) ? $data['form_data'] : [],
            members: is_array($data['members'] ?? null) ? array_values($data['members']) : [],
        );
    }

    public function toArray(): array
    {
        return [
            'applicant_id' => $this->applicant_id,
            'service_id' => $this->service_id,
            'type' => $this->type,
            'title' => $this->title,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'form_data' => $this->form_data,
        ];
    }
}
