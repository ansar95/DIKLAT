<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class HospitalUnitData extends BaseDto
{
    public function __construct(
        public string $name,
        public string $code,
        public ?string $description,
        public bool $is_active,
        public int $sort_order,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            code: $data['code'] ?? '',
            description: $data['description'] ?? null,
            is_active: $data['is_active'] ?? true,
            sort_order: $data['sort_order'] ?? 0,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }
}
