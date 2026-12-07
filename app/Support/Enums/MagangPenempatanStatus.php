<?php

namespace App\Support\Enums;

use Illuminate\Support\Carbon;

/**
 * Status periode penempatan magang.
 *
 * Yang disimpan di database hanya Terjadwal (scheduled) atau Dibatalkan (cancelled).
 * Aktif dan Selesai dihitung dari tanggal periode terhadap hari ini.
 */
enum MagangPenempatanStatus: string
{
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Active => 'Aktif',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'info',
            self::Active => 'success',
            self::Completed => 'gray',
            self::Cancelled => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Scheduled => 'heroicon-o-calendar-days',
            self::Active => 'heroicon-o-play-circle',
            self::Completed => 'heroicon-o-check-badge',
            self::Cancelled => 'heroicon-o-no-symbol',
        };
    }

    public static function resolve(self $stored, Carbon $start, Carbon $end, ?Carbon $today = null): self
    {
        if ($stored === self::Cancelled) {
            return self::Cancelled;
        }

        $today = ($today ?? Carbon::today())->copy()->startOfDay();

        return match (true) {
            $today->lt($start->copy()->startOfDay()) => self::Scheduled,
            $today->gt($end->copy()->startOfDay()) => self::Completed,
            default => self::Active,
        };
    }
}
