<?php

namespace App\Support\Enums;

enum CollectionType: string
{
    case Thesis = 'tesis';
    case Dissertation = 'disertasi';
    case Skripsi = 'skripsi';
    case Research = 'penelitian';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Thesis => 'Tesis',
            self::Dissertation => 'Disertasi',
            self::Skripsi => 'Skripsi',
            self::Research => 'Penelitian',
            self::Other => 'Lainnya',
        };
    }

    public static function labelFor(?string $value, ?string $other = null): string
    {
        if (blank($value)) {
            return '-';
        }

        $enum = self::tryFrom($value);

        if ($enum === self::Other) {
            return filled($other) ? (string) $other : $enum->label();
        }

        return $enum?->label() ?? $value;
    }
}
