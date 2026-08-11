<?php

namespace App\Support\Enums;

enum DocumentVerificationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case RevisionRequired = 'revision_required';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum diverifikasi',
            self::Approved => 'Sesuai',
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
}
