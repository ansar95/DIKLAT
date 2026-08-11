<?php

namespace App\Support\Enums;

enum IssuedLetterStatus: string
{
    case Valid = 'valid';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::Revoked => 'Tidak Valid',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Revoked => 'danger',
        };
    }
}
