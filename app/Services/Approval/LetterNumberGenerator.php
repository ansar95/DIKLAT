<?php

namespace App\Services\Approval;

use App\Models\IssuedLetter;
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
        $serviceCode = strtoupper((string) $service->code);
        $sequenceCode = (string) config('diklat.letter.sequence_code', 'SRT');
        $sequence = $this->nextSequence($sequenceCode.'-'.$serviceCode, (int) now()->year);

        return $this->format($this->letterNumberSettings->format(), $serviceCode, $sequence);
    }

    /**
     * Nomor Surat Keterangan Selesai: format & prefix mengikuti pengaturan nomor surat,
     * tetapi memakai urutan tersendiri dan kode surat sendiri agar tidak bentrok dengan Surat Izin.
     */
    public function generateForCompletion(Service $service): string
    {
        $serviceCode = strtoupper((string) $service->code);
        $permitCode = (string) config('diklat.letter.sequence_code', 'SRT');
        $completionCode = (string) config('diklat.completion_letter.sequence_code', 'SKS');
        $format = $this->letterNumberSettings->format();

        if ($permitCode !== '' && str_contains($format, $permitCode)) {
            $format = str_replace($permitCode, $completionCode, $format);
            $formatServiceCode = $serviceCode;
        } else {
            $formatServiceCode = $completionCode.'-'.$serviceCode;
        }

        do {
            $sequence = $this->nextSequence($completionCode.'-'.$serviceCode, (int) now()->year);
            $number = $this->format($format, $formatServiceCode, $sequence);
        } while (IssuedLetter::withTrashed()->where('letter_number', $number)->exists());

        return $number;
    }

    protected function nextSequence(string $key, int $year): int
    {
        return DB::transaction(function () use ($key, $year) {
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
    }

    protected function format(string $format, string $serviceCode, int $sequence): string
    {
        $now = now();
        $settings = $this->letterNumberSettings->all();

        return str_replace(
            ['{PREFIX}', '{SERVICE}', '{YEAR}', '{MONTH_ROMAN}', '{MONTH}', '{SEQ}'],
            [
                $settings['prefix'],
                $serviceCode,
                (string) $now->year,
                RomanNumeral::fromMonth((int) $now->month),
                $now->format('m'),
                str_pad((string) $sequence, $settings['sequence_padding'], '0', STR_PAD_LEFT),
            ],
            $format,
        );
    }
}
