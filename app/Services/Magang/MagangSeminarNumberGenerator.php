<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangSeminarJadwal;

/**
 * Kode jadwal seminar magang, mis. SEM-MAG-2026-000001. Satu jadwal berisi banyak peserta,
 * sehingga tidak memakai nomor registrasi peserta.
 */
class MagangSeminarNumberGenerator extends MagangRegistrationNumberGenerator
{
    protected string $configKey = 'diklat.magang.seminar';

    protected string $defaultPrefix = 'SEM-MAG';

    protected string $defaultSequenceCode = 'MAGANG_SEM';

    protected function exists(string $number): bool
    {
        return MagangSeminarJadwal::withTrashed()->where('code', $number)->exists();
    }
}
