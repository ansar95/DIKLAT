<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangTagihan;

/**
 * Nomor invoice magang, mis. INV-MAG-2026-000001. Terpisah dari nomor registrasi peserta.
 */
class MagangInvoiceNumberGenerator extends MagangRegistrationNumberGenerator
{
    protected string $configKey = 'diklat.magang.invoice';

    protected string $defaultPrefix = 'INV-MAG';

    protected string $defaultSequenceCode = 'MAGANG_INV';

    protected function exists(string $number): bool
    {
        return MagangTagihan::withTrashed()->where('invoice_number', $number)->exists();
    }
}
