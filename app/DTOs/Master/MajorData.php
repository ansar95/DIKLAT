<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class MajorData extends BaseDto
{
    public function __construct(
        public string $study_program_id,
        public string $name,
        public ?string $code,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            study_program_id: $data['study_program_id'] ?? '',
            name: $data['name'] ?? '',
            code: $data['code'] ?? null,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'study_program_id' => $this->study_program_id,
            'name' => $this->name,
            'code' => $this->code,
            'is_active' => $this->is_active,
        ];
    }
}
