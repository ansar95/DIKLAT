<?php

namespace App\Support\Enums;

enum TariffCategory: string
{
    case Application = 'application';
    case Internship = 'internship';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'Penelitian & Pengambilan Data',
            self::Internship => 'Magang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Application => 'primary',
            self::Internship => 'secondary',
        };
    }

    /**
     * Tarif kategori ini terikat pada layanan tertentu.
     */
    public function requiresService(): bool
    {
        return $this === self::Application;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
