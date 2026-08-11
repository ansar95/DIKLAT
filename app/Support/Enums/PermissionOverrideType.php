<?php

namespace App\Support\Enums;

enum PermissionOverrideType: string
{
    case Allow = 'allow';
    case Deny = 'deny';

    public function label(): string
    {
        return match ($this) {
            self::Allow => 'Izinkan',
            self::Deny => 'Tolak',
        };
    }
}
