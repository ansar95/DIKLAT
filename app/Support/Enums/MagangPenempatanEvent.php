<?php

namespace App\Support\Enums;

/**
 * Aktivitas penempatan magang (append-only, magang_penempatan_histories).
 */
enum MagangPenempatanEvent: string
{
    case Created = 'created';
    case BulkAssigned = 'bulk_assigned';
    case Updated = 'updated';
    case Cancelled = 'cancelled';
    case InternshipPeriodSet = 'internship_period_set';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Penempatan dibuat',
            self::BulkAssigned => 'Penempatan dibuat (beberapa peserta)',
            self::Updated => 'Penempatan diubah',
            self::Cancelled => 'Penempatan dibatalkan',
            self::InternshipPeriodSet => 'Masa magang ditetapkan',
        };
    }

    /**
     * Status titik pada x-ui.timeline.
     */
    public function timelineStatus(): string
    {
        return match ($this) {
            self::Created, self::BulkAssigned => 'completed',
            self::Cancelled => 'pending',
            default => 'current',
        };
    }
}
