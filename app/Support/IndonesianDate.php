<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class IndonesianDate
{
    /**
     * @var array<int, string>
     */
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function long(CarbonInterface|string|null $date = null): string
    {
        $carbon = self::toCarbon($date);

        if (! $carbon) {
            return '-';
        }

        return $carbon->day.' '.self::MONTHS[(int) $carbon->month].' '.$carbon->year;
    }

    public static function short(CarbonInterface|string|null $date = null): string
    {
        $carbon = self::toCarbon($date);

        return $carbon?->format('d/m/Y') ?? '-';
    }

    protected static function toCarbon(CarbonInterface|string|null $date): ?Carbon
    {
        if ($date === null || $date === '') {
            return null;
        }

        if ($date instanceof CarbonInterface) {
            return Carbon::instance($date);
        }

        return Carbon::parse($date);
    }
}
