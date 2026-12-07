<?php

namespace App\Support\Enums;

/**
 * Status penilaian akhir magang.
 *
 * Belum Siap / Siap Dinilai dihitung dari seluruh periode penempatan dan lembar pemantauan;
 * yang disimpan di database hanya Dalam Proses (in_progress) dan Selesai (completed).
 */
enum MagangPenilaianAkhirStatus: string
{
    case NotReady = 'not_ready';
    case Ready = 'ready';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::NotReady => 'Belum Siap Dinilai',
            self::Ready => 'Siap Dinilai',
            self::InProgress => 'Dalam Proses',
            self::Completed => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotReady => 'gray',
            self::Ready => 'info',
            self::InProgress => 'warning',
            self::Completed => 'success',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::NotReady => 'heroicon-o-clock',
            self::Ready => 'heroicon-o-clipboard-document-check',
            self::InProgress => 'heroicon-o-pencil-square',
            self::Completed => 'heroicon-o-check-badge',
        };
    }
}
