<?php

namespace App\DTOs\Role;

use App\DTOs\Concerns\BaseDto;

class RoleData extends BaseDto
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $label = null,
        public readonly ?string $description = null,
        public readonly string $color = '#6E0323',
        public readonly bool $is_active = true,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            name: (string) $data['name'],
            label: $data['label'] ?? null,
            description: $data['description'] ?? null,
            color: (string) ($data['color'] ?? '#6E0323'),
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'guard_name' => 'web',
            'label' => $this->label ?? $this->name,
            'description' => $this->description,
            'color' => $this->color,
            'is_active' => $this->is_active,
        ];
    }
}
