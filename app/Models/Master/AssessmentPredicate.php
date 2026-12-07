<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Master predikat penilaian akhir magang (A, B+, B, ...). Rentang nilai opsional: predikat otomatis
 * hanya dihitung bila DIKLAT mengisi rentang pada master ini.
 */
class AssessmentPredicate extends BaseModel
{
    protected $table = 'magang_predikat';

    protected $fillable = [
        'code',
        'name',
        'min_score',
        'max_score',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'float',
            'max_score' => 'float',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('code');
    }

    public function scopeWithRange(Builder $query): Builder
    {
        return $query->whereNotNull('min_score')->whereNotNull('max_score');
    }

    public function hasRange(): bool
    {
        return $this->min_score !== null && $this->max_score !== null;
    }

    public function covers(float $score): bool
    {
        return $this->hasRange() && $score >= $this->min_score && $score <= $this->max_score;
    }

    public function rangeLabel(): string
    {
        if (! $this->hasRange()) {
            return 'Belum dikonfigurasi';
        }

        return self::formatScore($this->min_score).' – '.self::formatScore($this->max_score);
    }

    public function label(): string
    {
        return $this->name !== $this->code ? $this->code.' — '.$this->name : $this->code;
    }

    public static function formatScore(?float $score): string
    {
        if ($score === null) {
            return '—';
        }

        return rtrim(rtrim(number_format($score, 2, ',', '.'), '0'), ',');
    }
}
