<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class SignatoryData extends BaseDto
{
    public function __construct(
        public string $name,
        public ?string $nip,
        public string $position,
        public ?string $signature_path,
        public bool $is_active,
        public ?string $valid_from,
        public ?string $valid_until,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            nip: $data['nip'] ?? null,
            position: $data['position'] ?? '',
            signature_path: $data['signature_path'] ?? null,
            is_active: $data['is_active'] ?? true,
            valid_from: $data['valid_from'] ?? null,
            valid_until: $data['valid_until'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'nip' => $this->nip,
            'position' => $this->position,
            'signature_path' => $this->signature_path,
            'is_active' => $this->is_active,
            'valid_from' => $this->valid_from,
            'valid_until' => $this->valid_until,
        ];
    }
}
