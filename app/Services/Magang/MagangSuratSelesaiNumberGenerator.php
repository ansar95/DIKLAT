<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangSuratSelesai;

/**
 * Nomor Surat Keterangan Selesai Magang, mis. SKSM/RSUD-DAYA/001/2026. Urutan per tahun di
 * registration_sequences; nomor yang sudah dipakai (termasuk surat dibatalkan) tidak pernah diulang.
 */
class MagangSuratSelesaiNumberGenerator extends MagangRegistrationNumberGenerator
{
    protected string $configKey = 'diklat.magang.completion_letter';

    protected string $defaultPrefix = 'SKSM';

    protected string $defaultSequenceCode = 'MAGANG_SKSM';

    protected function exists(string $number): bool
    {
        return MagangSuratSelesai::withTrashed()->where('nomor_surat', $number)->exists();
    }

    protected function format(int $year, int $sequence): string
    {
        $month = (int) now()->month;
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month - 1];

        return str_replace(
            ['{MONTH_ROMAN}', '{MONTH}'],
            [$roman, str_pad((string) $month, 2, '0', STR_PAD_LEFT)],
            parent::format($year, $sequence),
        );
    }
}
