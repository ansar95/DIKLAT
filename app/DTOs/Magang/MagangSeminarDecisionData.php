<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Keputusan verifikasi pengajuan seminar: approve, revision (catatan wajib), atau reject (alasan wajib).
 */
class MagangSeminarDecisionData extends BaseDto
{
    public const APPROVE = 'approve';

    public const REVISION = 'revision';

    public const REJECT = 'reject';

    public function __construct(
        public readonly string $decision,
        public readonly ?string $notes,
    ) {}

    /**
     * @return list<string>
     */
    public static function decisions(): array
    {
        return [self::APPROVE, self::REVISION, self::REJECT];
    }

    public static function fromArray(array $data): static
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return new static(
            decision: (string) ($data['decision'] ?? ''),
            notes: $notes !== '' ? $notes : null,
        );
    }

    public function toArray(): array
    {
        return [
            'decision' => $this->decision,
            'notes' => $this->notes,
        ];
    }
}
