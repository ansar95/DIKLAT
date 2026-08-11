<?php

namespace App\DTOs\Permission;

use App\DTOs\Concerns\BaseDto;

class PermissionData extends BaseDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $module,
        public readonly ?string $label = null,
        public readonly ?string $description = null,
        public readonly int $sort_order = 0,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            name: (string) $data['name'],
            module: (string) $data['module'],
            label: $data['label'] ?? null,
            description: $data['description'] ?? null,
            sort_order: (int) ($data['sort_order'] ?? 0),
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'guard_name' => 'web',
            'module' => $this->module,
            'label' => $this->label ?? $this->name,
            'description' => $this->description,
            'sort_order' => $this->sort_order,
        ];
    }
}
