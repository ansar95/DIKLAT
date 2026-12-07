<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Akun portal permohonan magang (satu akun per surat masuk).
 */
class MagangPortalAccountData extends BaseDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
    ) {}

    public static function fromArray(array $data): static
    {
        $phone = trim((string) ($data['phone'] ?? ''));

        return new static(
            name: trim((string) ($data['name'] ?? '')),
            email: strtolower(trim((string) ($data['email'] ?? ''))),
            phone: $phone !== '' ? $phone : null,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ];
    }
}
