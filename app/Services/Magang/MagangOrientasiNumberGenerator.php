<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangOrientasi;

/**
 * Kode jadwal orientasi magang, mis. ORI-MAG-2026-000001. Terpisah dari nomor registrasi peserta.
 */
class MagangOrientasiNumberGenerator extends MagangRegistrationNumberGenerator
{
    protected string $configKey = 'diklat.magang.orientation';

    protected string $defaultPrefix = 'ORI-MAG';

    protected string $defaultSequenceCode = 'MAGANG_ORI';

    protected function exists(string $number): bool
    {
        return MagangOrientasi::withTrashed()->where('code', $number)->exists();
    }
}
