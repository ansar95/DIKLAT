<?php

namespace App\Services\Application;

use App\Models\Application;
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
        $prefix = (string) config('diklat.registration.prefix', 'DIKLAT');
        $padding = (int) config('diklat.registration.sequence_padding', 4);
        $format = (string) config('diklat.registration.format', '{PREFIX}/{SERVICE}/{YEAR}/{SEQ}');

        $sequence = DB::transaction(function () use ($code, $year, $prefix) {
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

            $maxExisting = $this->maxExistingSequence($prefix, $code, $year);
            $row->last_sequence = max((int) $row->last_sequence, $maxExisting) + 1;
            $row->save();

            return (int) $row->last_sequence;
        });

        return str_replace(
            ['{PREFIX}', '{SERVICE}', '{YEAR}', '{MONTH}', '{SEQ}'],
            [$prefix, $code, (string) $year, $month, str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT)],
            $format,
        );
    }

    protected function maxExistingSequence(string $prefix, string $serviceCode, int $year): int
    {
        $needle = "{$prefix}/{$serviceCode}/{$year}/";

        return (int) Application::query()
            ->where('registration_number', 'like', $needle.'%')
            ->pluck('registration_number')
            ->map(function (string $number) use ($needle): int {
                if (! str_starts_with($number, $needle)) {
                    return 0;
                }

                $seq = substr($number, strlen($needle));

                return ctype_digit($seq) ? (int) $seq : 0;
            })
            ->max();
    }
}
