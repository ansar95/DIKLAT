<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

/**
 * Isi pengajuan seminar: judul (dapat diubah sampai diverifikasi) dan catatan opsional.
 * Belum ada dokumen pendukung wajib.
 */
class MagangSeminarPengajuanData extends BaseDto
{
    public function __construct(
        public readonly ?string $title,
        public readonly ?string $notes,
    ) {}

    public static function fromArray(array $data): static
    {
        $clean = fn (string $key) => ($value = trim((string) ($data[$key] ?? ''))) !== '' ? $value : null;

        return new static(
            title: $clean('title'),
            notes: $clean('notes'),
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'notes' => $this->notes,
        ];
    }
}
