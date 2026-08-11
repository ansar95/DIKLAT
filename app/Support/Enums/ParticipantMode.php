<?php

namespace App\Support\Enums;

enum ParticipantMode: string
{
    case Individual = 'individual';
    case Group = 'group';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individu',
            self::Group => 'Kelompok',
        };
    }
}
