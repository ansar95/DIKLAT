<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\RequirementCategory;

class ServiceRequirementData extends BaseDto
{
    public function __construct(
        public ?string $service_id,
        public string $name,
        public string $code,
        public bool $is_required,
        public string $allowed_mimes,
        public int $max_size_kb,
        public ?string $notes,
        public bool $is_active,
        public int $sort_order,
        public string $category = 'application',
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            service_id: filled($data['service_id'] ?? null) ? (string) $data['service_id'] : null,
            name: $data['name'] ?? '',
            code: $data['code'] ?? '',
            is_required: $data['is_required'] ?? true,
            allowed_mimes: $data['allowed_mimes'] ?? '',
            max_size_kb: $data['max_size_kb'] ?? 0,
            notes: $data['notes'] ?? null,
            is_active: $data['is_active'] ?? true,
            sort_order: $data['sort_order'] ?? 0,
            category: RequirementCategory::tryFrom((string) ($data['category'] ?? ''))?->value
                ?? RequirementCategory::Application->value,
        );
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->service_id,
            'category' => $this->category,
            'name' => $this->name,
            'code' => $this->code,
            'is_required' => $this->is_required,
            'allowed_mimes' => $this->allowed_mimes,
            'max_size_kb' => $this->max_size_kb,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }
}
