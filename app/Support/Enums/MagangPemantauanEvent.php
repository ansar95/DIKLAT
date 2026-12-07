<?php

namespace App\Support\Enums;

/**
 * Aktivitas lembar pemantauan (append-only, magang_pemantauan_histories).
 */
enum MagangPemantauanEvent: string
{
    case SheetCreated = 'sheet_created';
    case EntryCreated = 'entry_created';
    case EntryUpdated = 'entry_updated';
    case SheetCompleted = 'sheet_completed';

    public function label(): string
    {
        return match ($this) {
            self::SheetCreated => 'Lembar pemantauan dibuat',
            self::EntryCreated => 'Monitoring dicatat',
            self::EntryUpdated => 'Monitoring diperbarui',
            self::SheetCompleted => 'Lembar pemantauan diselesaikan',
        };
    }

    public function timelineStatus(): string
    {
        return match ($this) {
            self::SheetCompleted => 'completed',
            self::EntryCreated, self::EntryUpdated => 'current',
            default => 'default',
        };
    }
}
