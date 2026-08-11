<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class LetterTemplateData extends BaseDto
{
    public function __construct(
        public ?string $service_id,
        public string $name,
        public string $body,
        public string $version,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            service_id: $data['service_id'] ?? null,
            name: $data['name'] ?? '',
            body: $data['body'] ?? '',
            version: $data['version'] ?? '',
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->service_id,
            'name' => $this->name,
            'body' => $this->body,
            'version' => $this->version,
            'is_active' => $this->is_active,
        ];
    }
}
