<?php

namespace App\Support\Enums;

/**
 * Status Surat Keterangan Selesai Magang. Draft: disiapkan tetapi peserta belum memenuhi syarat;
 * Siap Diterbitkan: draft dengan syarat terpenuhi; Diterbitkan: bernomor dan berlaku; Dibatalkan: tidak berlaku.
 */
enum MagangSuratSelesaiStatus: string
{
    case Draft = 'draft';
    case ReadyToIssue = 'ready';
    case Issued = 'issued';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::ReadyToIssue => 'Siap Diterbitkan',
            self::Issued => 'Diterbitkan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::ReadyToIssue => 'info',
            self::Issued => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [self::Draft, self::ReadyToIssue], true);
    }
}
