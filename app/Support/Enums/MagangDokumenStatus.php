<?php

namespace App\Support\Enums;

enum MagangDokumenStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case RevisionRequired = 'revision_required';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Verifikasi',
            self::Approved => 'Disetujui',
            self::RevisionRequired => 'Perlu Revisi',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Approved => 'success',
            self::RevisionRequired => 'warning',
            self::Rejected => 'danger',
        };
    }

    public function requiresNote(): bool
    {
        return in_array($this, [self::RevisionRequired, self::Rejected], true);
    }

    /**
     * Status yang dapat dipilih petugas saat memverifikasi dokumen.
     *
     * @return list<self>
     */
    public static function decisions(): array
    {
        return [self::Approved, self::RevisionRequired, self::Rejected];
    }
}
