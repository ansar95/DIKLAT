<?php

namespace App\Support\Enums;

/**
 * Status orientasi peserta, terpisah dari status pendaftaran (MagangPesertaStatus).
 * Selesai = mengikuti orientasi yang telah diselesaikan dengan kehadiran Hadir → Siap Ditempatkan.
 */
enum MagangPesertaOrientasiStatus: string
{
    case NotScheduled = 'not_scheduled';
    case Scheduled = 'scheduled';
    case Absent = 'absent';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::NotScheduled => 'Belum Dijadwalkan',
            self::Scheduled => 'Terjadwal',
            self::Absent => 'Tidak Hadir',
            self::Completed => 'Selesai Orientasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotScheduled => 'gray',
            self::Scheduled => 'info',
            self::Absent => 'warning',
            self::Completed => 'success',
        };
    }

    /**
     * Peserta boleh ditambahkan ke jadwal orientasi (bila syarat pembayaran terpenuhi).
     */
    public function isSchedulable(): bool
    {
        return in_array($this, [self::NotScheduled, self::Absent], true);
    }

    /**
     * @return list<string>
     */
    public static function schedulableValues(): array
    {
        return [self::NotScheduled->value, self::Absent->value];
    }
}
