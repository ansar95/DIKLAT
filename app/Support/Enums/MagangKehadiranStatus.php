<?php

namespace App\Support\Enums;

/**
 * Kehadiran peserta pada satu jadwal orientasi.
 */
enum MagangKehadiranStatus: string
{
    case Pending = 'pending';
    case Present = 'present';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Diisi',
            self::Present => 'Hadir',
            self::Absent => 'Tidak Hadir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Present => 'success',
            self::Absent => 'danger',
        };
    }

    /**
     * @return list<self>
     */
    public static function decisions(): array
    {
        return [self::Present, self::Absent];
    }
}
