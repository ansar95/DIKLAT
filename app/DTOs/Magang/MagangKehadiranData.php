<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\MagangKehadiranStatus;

/**
 * Pencatatan kehadiran peserta orientasi. Jam hadir hanya disimpan bila peserta hadir.
 */
class MagangKehadiranData extends BaseDto
{
    public function __construct(
        public readonly MagangKehadiranStatus $status,
        public readonly ?string $attendedAt,
        public readonly ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        $clean = fn (string $key) => ($value = trim((string) ($data[$key] ?? ''))) !== '' ? $value : null;
        $status = MagangKehadiranStatus::tryFrom((string) ($data['status'] ?? '')) ?? MagangKehadiranStatus::Pending;
        $time = $clean('attended_at');

        return new static(
            status: $status,
            attendedAt: $status === MagangKehadiranStatus::Present && $time ? substr($time, 0, 5) : null,
            notes: $clean('notes'),
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'attended_at' => $this->attendedAt,
            'notes' => $this->notes,
        ];
    }
}
