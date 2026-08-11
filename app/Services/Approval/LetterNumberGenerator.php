<?php

namespace App\Services\Approval;

use App\Models\Master\Service;
use App\Models\RegistrationSequence;
use App\Services\Concerns\BaseService;
use App\Services\Settings\LetterNumberSettingService;
use App\Support\RomanNumeral;
use Illuminate\Support\Facades\DB;

class LetterNumberGenerator extends BaseService
{
    public function __construct(
        protected LetterNumberSettingService $letterNumberSettings,
    ) {}

    public function generate(Service $service): string
    {
        $now = now();
        $year = (int) $now->year;
        $month = $now->format('m');
        $monthRoman = RomanNumeral::fromMonth((int) $now->month);
        $serviceCode = strtoupper((string) $service->code);
        $sequenceCode = (string) config('diklat.letter.sequence_code', 'SRT');
        $key = $sequenceCode.'-'.$serviceCode;

        $sequence = DB::transaction(function () use ($key, $year) {
            $row = RegistrationSequence::query()
                ->where('service_code', $key)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $row = RegistrationSequence::query()->create([
                    'service_code' => $key,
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

        $settings = $this->letterNumberSettings->all();
        $padding = $settings['sequence_padding'];
        $prefix = $settings['prefix'];
        $format = $settings['format'];

        return str_replace(
            ['{PREFIX}', '{SERVICE}', '{YEAR}', '{MONTH_ROMAN}', '{MONTH}', '{SEQ}'],
            [
                $prefix,
                $serviceCode,
                (string) $year,
                $monthRoman,
                $month,
                str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT),
            ],
            $format,
        );
    }
}
