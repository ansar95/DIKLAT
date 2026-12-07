<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPeserta;
use App\Models\RegistrationSequence;
use App\Services\Concerns\BaseService;
use Illuminate\Support\Facades\DB;

/**
 * Nomor registrasi internal peserta magang, mis. MAG-2026-000001.
 * Urutan disimpan di registration_sequences dengan kode terpisah dari layanan lain.
 */
class MagangRegistrationNumberGenerator extends BaseService
{
    protected string $configKey = 'diklat.magang.registration';

    protected string $defaultPrefix = 'MAG';

    protected string $defaultSequenceCode = 'MAGANG';

    public function generate(): string
    {
        $year = (int) now()->year;
        $code = (string) config($this->configKey.'.sequence_code', $this->defaultSequenceCode);

        do {
            $number = $this->format($year, $this->nextSequence($code, $year));
        } while ($this->exists($number));

        return $number;
    }

    protected function exists(string $number): bool
    {
        return MagangPeserta::withTrashed()->where('registration_number', $number)->exists();
    }

    protected function nextSequence(string $code, int $year): int
    {
        return DB::transaction(function () use ($code, $year) {
            $row = RegistrationSequence::query()
                ->where('service_code', $code)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $created = RegistrationSequence::query()->create([
                    'service_code' => $code,
                    'year' => $year,
                    'last_sequence' => 0,
                ]);

                $row = RegistrationSequence::query()->whereKey($created->id)->lockForUpdate()->firstOrFail();
            }

            $row->last_sequence = (int) $row->last_sequence + 1;
            $row->save();

            return (int) $row->last_sequence;
        });
    }

    protected function format(int $year, int $sequence): string
    {
        $format = (string) config($this->configKey.'.format', '{PREFIX}-{YEAR}-{SEQ}');
        $prefix = (string) config($this->configKey.'.prefix', $this->defaultPrefix);
        $padding = (int) config($this->configKey.'.sequence_padding', 6);

        return str_replace(
            ['{PREFIX}', '{YEAR}', '{SEQ}'],
            [$prefix, (string) $year, str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT)],
            $format,
        );
    }
}
