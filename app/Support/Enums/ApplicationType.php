<?php

namespace App\Support\Enums;

enum ApplicationType: string
{
    case ResearchPermit = 'research_permit';
    case DataCollectionPermit = 'data_collection_permit';

    public function label(): string
    {
        return match ($this) {
            self::ResearchPermit => 'Izin Penelitian',
            self::DataCollectionPermit => 'Izin Pengambilan Data',
        };
    }

    public function serviceCode(): string
    {
        return match ($this) {
            self::ResearchPermit => 'PEN',
            self::DataCollectionPermit => 'DATA',
        };
    }

    public static function fromServiceCode(string $code): ?self
    {
        return match (strtoupper($code)) {
            'PEN' => self::ResearchPermit,
            'DATA' => self::DataCollectionPermit,
            default => null,
        };
    }
}
