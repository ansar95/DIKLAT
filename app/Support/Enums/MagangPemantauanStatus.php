<?php

namespace App\Support\Enums;

/**
 * Status lembar pemantauan per periode penempatan.
 */
enum MagangPemantauanStatus: string
{
    case NotAssessed = 'not_assessed';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::NotAssessed => 'Belum Dinilai',
            self::InProgress => 'Dalam Proses',
            self::Completed => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotAssessed => 'gray',
            self::InProgress => 'warning',
            self::Completed => 'success',
        };
    }
}
