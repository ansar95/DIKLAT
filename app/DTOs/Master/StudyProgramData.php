<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class StudyProgramData extends BaseDto
{
    public function __construct(
        public string $campus_id,
        public string $name,
        public ?string $code,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            campus_id: $data['campus_id'] ?? '',
            name: $data['name'] ?? '',
            code: $data['code'] ?? null,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'campus_id' => $this->campus_id,
            'name' => $this->name,
            'code' => $this->code,
            'is_active' => $this->is_active,
        ];
    }
}
