<?php

namespace App\Support\Enums;

/**
 * Tipe penilaian aspek pemantauan magang.
 */
enum MonitoringAssessmentType: string
{
    case YesNo = 'yes_no';
    case Numeric = 'numeric';
    case Note = 'note';
    case Choice = 'choice';

    public function label(): string
    {
        return match ($this) {
            self::YesNo => 'Ya / Tidak',
            self::Numeric => 'Nilai Angka',
            self::Note => 'Catatan',
            self::Choice => 'Pilihan',
        };
    }

    /**
     * Label nilai tersimpan untuk ditampilkan.
     */
    public function displayValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($this) {
            self::YesNo => $value === 'yes' ? 'Ya' : 'Tidak',
            default => $value,
        };
    }
}
