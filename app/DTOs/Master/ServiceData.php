<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class ServiceData extends BaseDto
{
    public function __construct(
        public string $name,
        public string $code,
        public ?string $description,
        public int $sla_days,
        public bool $is_active,
        public ?string $icon,
        public ?string $badge_color,
        public int $sort_order,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            code: $data['code'] ?? '',
            description: $data['description'] ?? null,
            sla_days: $data['sla_days'] ?? 0,
            is_active: $data['is_active'] ?? true,
            icon: $data['icon'] ?? null,
            badge_color: $data['badge_color'] ?? null,
            sort_order: $data['sort_order'] ?? 0,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'sla_days' => $this->sla_days,
            'is_active' => $this->is_active,
            'icon' => $this->icon,
            'badge_color' => $this->badge_color,
            'sort_order' => $this->sort_order,
        ];
    }
}
