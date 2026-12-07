<?php

namespace App\Support\Enums;

enum RequirementCategory: string
{
    case Application = 'application';
    case PostActivity = 'post_activity';
    case Internship = 'internship';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'Pengajuan',
            self::PostActivity => 'Pasca Kegiatan',
            self::Internship => 'Magang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Application => 'primary',
            self::PostActivity => 'secondary',
            self::Internship => 'info',
        };
    }

    /**
     * Persyaratan Magang berlaku umum (tidak terikat layanan Penelitian/Pengambilan Data).
     */
    public function requiresService(): bool
    {
        return $this !== self::Internship;
    }
}
