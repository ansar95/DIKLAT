<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Data konfirmasi transfer yang menyertai unggahan bukti pembayaran magang.
 */
class MagangPembayaranData extends BaseDto
{
    public function __construct(
        public readonly string $transferDate,
        public readonly string $senderBank,
        public readonly string $senderName,
        public readonly string $transferAmount,
        public readonly ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return new static(
            transferDate: (string) ($data['transfer_date'] ?? ''),
            senderBank: trim((string) ($data['sender_bank'] ?? '')),
            senderName: trim((string) ($data['sender_name'] ?? '')),
            transferAmount: (string) ($data['transfer_amount'] ?? '0'),
            notes: $notes !== '' ? $notes : null,
        );
    }

    public function toArray(): array
    {
        return [
            'transfer_date' => $this->transferDate,
            'sender_bank' => $this->senderBank,
            'sender_name' => $this->senderName,
            'transfer_amount' => $this->transferAmount,
            'notes' => $this->notes,
        ];
    }
}
