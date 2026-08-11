<?php

namespace App\Services\Settings;

use App\Models\AppSetting;
use App\Services\Concerns\BaseService;
use App\Support\RomanNumeral;

class LetterNumberSettingService extends BaseService
{
    public function format(): string
    {
        return (string) AppSetting::getValue(
            AppSetting::LETTER_NUMBER_FORMAT,
            (string) config('diklat.letter.format', '{PREFIX}/SRT/{SERVICE}/{YEAR}/{SEQ}'),
        );
    }

    public function prefix(): string
    {
        return (string) AppSetting::getValue(
            AppSetting::LETTER_NUMBER_PREFIX,
            (string) config('diklat.letter.prefix', 'DIKLAT'),
        );
    }

    public function sequencePadding(): int
    {
        $value = AppSetting::getValue(
            AppSetting::LETTER_NUMBER_SEQ_PADDING,
            (string) config('diklat.letter.sequence_padding', 4),
        );

        return max(1, min(8, (int) $value));
    }

    /**
     * @return array{format: string, prefix: string, sequence_padding: int}
     */
    public function all(): array
    {
        return [
            'format' => $this->format(),
            'prefix' => $this->prefix(),
            'sequence_padding' => $this->sequencePadding(),
        ];
    }

    /**
     * @param  array{format: string, prefix: string, sequence_padding: int|string}  $data
     * @return array{format: string, prefix: string, sequence_padding: int}
     */
    public function save(array $data): array
    {
        $format = trim((string) ($data['format'] ?? ''));
        $prefix = trim((string) ($data['prefix'] ?? ''));
        $padding = max(1, min(8, (int) ($data['sequence_padding'] ?? 4)));

        AppSetting::setValue(AppSetting::LETTER_NUMBER_FORMAT, $format);
        AppSetting::setValue(AppSetting::LETTER_NUMBER_PREFIX, $prefix);
        AppSetting::setValue(AppSetting::LETTER_NUMBER_SEQ_PADDING, (string) $padding);

        return $this->all();
    }

    public function preview(?string $format = null, ?string $prefix = null, ?int $padding = null): string
    {
        $format ??= $this->format();
        $prefix ??= $this->prefix();
        $padding ??= $this->sequencePadding();

        return str_replace(
            ['{PREFIX}', '{SERVICE}', '{YEAR}', '{MONTH_ROMAN}', '{MONTH}', '{SEQ}'],
            [
                $prefix !== '' ? $prefix : 'DIKLAT',
                'PEN',
                (string) now()->year,
                RomanNumeral::fromMonth((int) now()->month),
                now()->format('m'),
                str_pad('1', $padding, '0', STR_PAD_LEFT),
            ],
            $format,
        );
    }
}
