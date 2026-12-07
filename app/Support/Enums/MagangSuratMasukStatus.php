<?php

namespace App\Support\Enums;

enum MagangSuratMasukStatus: string
{
    case AwaitingVerification = 'awaiting_verification';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::Verified => 'Terverifikasi',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }
}
