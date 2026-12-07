<?php

namespace App\Support\Enums;

enum MagangPesertaStatus: string
{
    case AwaitingVerification = 'awaiting_verification';
    case Verified = 'verified';
    case RevisionRequired = 'revision_required';
    case Rejected = 'rejected';
    case Active = 'active';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::Verified => 'Lolos Verifikasi',
            self::RevisionRequired => 'Perlu Revisi',
            self::Rejected => 'Ditolak',
            self::Active => 'Aktif',
            self::Completed => 'Selesai',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'Menunggu',
            self::Verified => 'Lolos',
            default => $this->label(),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'gray',
            self::Verified => 'success',
            self::RevisionRequired => 'warning',
            self::Rejected => 'danger',
            self::Active => 'success',
            self::Completed => 'secondary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'heroicon-o-clock',
            self::Verified => 'heroicon-o-check-badge',
            self::RevisionRequired => 'heroicon-o-arrow-path',
            self::Rejected => 'heroicon-o-x-circle',
            self::Active => 'heroicon-o-check-circle',
            self::Completed => 'heroicon-o-flag',
        };
    }

    /**
     * Tone untuk x-ui.statistic-card (tidak mengenal 'gray').
     */
    public function tone(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'secondary',
            self::RevisionRequired => 'warning',
            self::Rejected => 'danger',
            self::Completed => 'primary',
            default => 'success',
        };
    }

    /**
     * Status yang berada di tahap verifikasi pendaftaran.
     *
     * @return list<self>
     */
    public static function verificationStatuses(): array
    {
        return [self::AwaitingVerification, self::RevisionRequired, self::Verified, self::Rejected];
    }

    /**
     * Petugas masih dapat memverifikasi data/dokumen pada status ini.
     */
    public function isVerifiable(): bool
    {
        return in_array($this, [self::AwaitingVerification, self::RevisionRequired], true);
    }
}
