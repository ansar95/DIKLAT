<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class CampusData extends BaseDto
{
    public function __construct(
        public string $name,
        public ?string $abbreviation,
        public ?string $city,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            abbreviation: $data['abbreviation'] ?? null,
            city: $data['city'] ?? null,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'abbreviation' => $this->abbreviation,
            'city' => $this->city,
            'is_active' => $this->is_active,
        ];
    }
}
