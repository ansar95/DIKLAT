<?php

namespace App\Support\Enums;

enum LoginLogStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case LoggedOut = 'logged_out';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Berhasil',
            self::Failed => 'Gagal',
            self::LoggedOut => 'Logout',
        };
    }
}
