<?php

namespace App\DTOs\Tariff;

use App\DTOs\Concerns\BaseDto;

class TariffDeterminationData extends BaseDto
{
    /**
     * @param  list<array{name: string, amount: float|int|string}>  $additional_fees
     */
    public function __construct(
        public readonly string $tariff_id,
        public readonly string $bank_account_id,
        public readonly float $final_base_amount,
        public readonly ?string $adjustment_reason = null,
        public readonly array $additional_fees = [],
        public readonly ?string $payment_notes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $fees = collect($data['additional_fees'] ?? [])
            ->filter(fn ($row) => filled($row['name'] ?? null) || filled($row['amount'] ?? null))
            ->map(fn ($row) => [
                'name' => (string) ($row['name'] ?? 'Biaya lain'),
                'amount' => (float) ($row['amount'] ?? 0),
            ])
            ->values()
            ->all();

        return new static(
            tariff_id: (string) $data['tariff_id'],
            bank_account_id: (string) $data['bank_account_id'],
            final_base_amount: (float) $data['final_base_amount'],
            adjustment_reason: $data['adjustment_reason'] ?? null,
            additional_fees: $fees,
            payment_notes: $data['payment_notes'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'tariff_id' => $this->tariff_id,
            'bank_account_id' => $this->bank_account_id,
            'final_base_amount' => $this->final_base_amount,
            'adjustment_reason' => $this->adjustment_reason,
            'additional_fees' => $this->additional_fees,
            'payment_notes' => $this->payment_notes,
        ];
    }

    public function additionalTotal(): float
    {
        return (float) collect($this->additional_fees)->sum(fn ($row) => (float) $row['amount']);
    }

    public function totalAmount(): float
    {
        return round($this->final_base_amount + $this->additionalTotal(), 2);
    }
}
