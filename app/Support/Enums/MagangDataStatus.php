<?php

namespace App\Support\Enums;

enum MagangDataStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case RevisionRequired = 'revision_required';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Diverifikasi',
            self::Approved => 'Data Sesuai',
            self::RevisionRequired => 'Data Perlu Diperbaiki',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Approved => 'success',
            self::RevisionRequired => 'warning',
        };
    }
}
