<?php

namespace App\Services\Application;

use App\Models\Master\Service;
use App\Models\RegistrationSequence;
use App\Services\Concerns\BaseService;
use Illuminate\Support\Facades\DB;

class RegistrationNumberGenerator extends BaseService
{
    public function generate(Service $service): string
    {
        $year = (int) now()->year;
        $month = now()->format('m');
        $code = strtoupper((string) $service->code);

        $sequence = DB::transaction(function () use ($code, $year) {
            $row = RegistrationSequence::query()
                ->where('service_code', $code)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $row = RegistrationSequence::query()->create([
                    'service_code' => $code,
                    'year' => $year,
                    'last_sequence' => 0,
                ]);

                $row = RegistrationSequence::query()
                    ->whereKey($row->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $row->last_sequence = (int) $row->last_sequence + 1;
            $row->save();

            return (int) $row->last_sequence;
        });

        $padding = (int) config('diklat.registration.sequence_padding', 4);
        $prefix = (string) config('diklat.registration.prefix', 'DIKLAT');
        $format = (string) config('diklat.registration.format', '{PREFIX}/{SERVICE}/{YEAR}/{SEQ}');

        return str_replace(
            ['{PREFIX}', '{SERVICE}', '{YEAR}', '{MONTH}', '{SEQ}'],
            [$prefix, $code, (string) $year, $month, str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT)],
            $format,
        );
    }
}
