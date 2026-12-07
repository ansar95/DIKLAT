<?php

namespace App\Support\Enums;

/**
 * Status jadwal orientasi magang.
 *
 * Alur: Draft → Terjadwal → Selesai; Draft/Terjadwal → Dibatalkan.
 */
enum MagangOrientasiStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Terjadwal',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Scheduled => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Draft => 'heroicon-o-pencil-square',
            self::Scheduled => 'heroicon-o-calendar-days',
            self::Completed => 'heroicon-o-check-badge',
            self::Cancelled => 'heroicon-o-no-symbol',
        };
    }

    /**
     * Jadwal yang masih berjalan: boleh diubah, ditambah peserta, dan dibatalkan.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Draft, self::Scheduled], true);
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [self::Draft->value, self::Scheduled->value];
    }
}
