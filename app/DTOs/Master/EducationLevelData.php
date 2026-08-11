<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class EducationLevelData extends BaseDto
{
    public function __construct(
        public string $name,
        public string $code,
        public int $sort_order,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            code: $data['code'] ?? '',
            sort_order: $data['sort_order'] ?? 0,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
