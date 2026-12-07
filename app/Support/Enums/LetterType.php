<?php

namespace App\Support\Enums;

enum LetterType: string
{
    case Permit = 'permit';
    case Completion = 'completion';
    case MagangCompletion = 'magang_completion';

    public function label(): string
    {
        return match ($this) {
            self::Permit => 'Surat Izin',
            self::Completion => 'Surat Keterangan Selesai',
            self::MagangCompletion => 'Surat Keterangan Selesai Magang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Permit => 'primary',
            self::Completion => 'success',
            self::MagangCompletion => 'secondary',
        };
    }
}
