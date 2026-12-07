<?php

namespace App\Support\Enums;

/**
 * Status tiap versi bukti pembayaran magang.
 */
enum MagangPembayaranStatus: string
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
            self::RevisionRequired => 'Perlu Perbaikan',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'info',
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
     * Status tagihan setelah keputusan verifikasi ini.
     */
    public function tagihanStatus(): MagangTagihanStatus
    {
        return match ($this) {
            self::Pending => MagangTagihanStatus::AwaitingVerification,
            self::Approved => MagangTagihanStatus::Paid,
            self::RevisionRequired => MagangTagihanStatus::RevisionRequired,
            self::Rejected => MagangTagihanStatus::Rejected,
        };
    }

    /**
     * @return list<self>
     */
    public static function decisions(): array
    {
        return [self::Approved, self::RevisionRequired, self::Rejected];
    }
}
