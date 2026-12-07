<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\LetterType;

class LetterTemplateData extends BaseDto
{
    public function __construct(
        public ?string $service_id,
        public string $name,
        public string $body,
        public string $version,
        public bool $is_active,
        public string $letter_type = 'permit',
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            service_id: $data['service_id'] ?? null,
            name: $data['name'] ?? '',
            body: $data['body'] ?? '',
            version: $data['version'] ?? '',
            is_active: $data['is_active'] ?? true,
            letter_type: LetterType::tryFrom((string) ($data['letter_type'] ?? ''))?->value
                ?? LetterType::Permit->value,
        );
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->service_id,
            'letter_type' => $this->letter_type,
            'name' => $this->name,
            'body' => $this->body,
            'version' => $this->version,
            'is_active' => $this->is_active,
        ];
    }
}
