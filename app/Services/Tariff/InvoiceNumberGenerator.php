<?php

namespace App\Services\Tariff;

use App\Models\RegistrationSequence;
use App\Services\Concerns\BaseService;
use Illuminate\Support\Facades\DB;

class InvoiceNumberGenerator extends BaseService
{
    public function generate(): string
    {
        $year = (int) now()->year;
        $month = now()->format('m');
        $code = (string) config('diklat.invoice.sequence_code', 'INV');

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

        $padding = (int) config('diklat.invoice.sequence_padding', 4);
        $prefix = (string) config('diklat.invoice.prefix', 'DIKLAT');
        $format = (string) config('diklat.invoice.format', '{PREFIX}/INV/{YEAR}/{SEQ}');

        return str_replace(
            ['{PREFIX}', '{YEAR}', '{MONTH}', '{SEQ}'],
            [$prefix, (string) $year, $month, str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT)],
            $format,
        );
    }
}
