<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Penetapan tarif peserta magang. Override nominal hanya dipakai bila pengguna berwenang.
 */
class MagangTariffDeterminationData extends BaseDto
{
    public function __construct(
        public readonly string $tariffId,
        public readonly bool $override,
        public readonly ?string $amount,
        public readonly ?string $overrideReason,
        public readonly ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        $clean = fn (string $key) => ($value = trim((string) ($data[$key] ?? ''))) !== '' ? $value : null;
        $override = filter_var($data['override'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return new static(
            tariffId: (string) ($data['tariff_id'] ?? ''),
            override: $override,
            amount: $override ? $clean('amount') : null,
            overrideReason: $override ? $clean('override_reason') : null,
            notes: $clean('notes'),
        );
    }

    public function toArray(): array
    {
        return [
            'tariff_id' => $this->tariffId,
            'override' => $this->override,
            'amount' => $this->amount,
            'override_reason' => $this->overrideReason,
            'notes' => $this->notes,
        ];
    }
}
