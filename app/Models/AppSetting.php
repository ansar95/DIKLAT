<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public const LETTERHEAD_PATH = 'letter.letterhead_path';

    public const LETTER_NUMBER_FORMAT = 'letter.number_format';

    public const LETTER_NUMBER_PREFIX = 'letter.number_prefix';

    public const LETTER_NUMBER_SEQ_PADDING = 'letter.number_seq_padding';

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $value = Cache::rememberForever(static::cacheKey($key), function () use ($key) {
            return static::query()->where('key', $key)->value('value');
        });

        return $value !== null && $value !== '' ? (string) $value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget(static::cacheKey($key));
    }

    public static function forgetValue(string $key): void
    {
        static::query()->where('key', $key)->delete();
        Cache::forget(static::cacheKey($key));
    }

    protected static function cacheKey(string $key): string
    {
        return 'app_setting:'.$key;
    }
}
