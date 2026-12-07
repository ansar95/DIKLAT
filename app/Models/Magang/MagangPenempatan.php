<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\HospitalUnit;
use App\Models\User;
use App\Support\Enums\MagangPenempatanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Periode penempatan magang: satu peserta, satu rentang tanggal, satu ruangan, satu CI.
 * Menjadi sumber periode/ruangan/CI bagi modul Lembar Pemantauan.
 */
class MagangPenempatan extends BaseModel
{
    protected $table = 'magang_penempatan';

    protected $fillable = [
        'peserta_id',
        'period_number',
        'start_date',
        'end_date',
        'ruangan_id',
        'ci_id',
        'status',
        'notes',
        'batch_id',
        'created_by',
        'updated_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => MagangPenempatanStatus::class,
            'cancelled_at' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(HospitalUnit::class, 'ruangan_id')->withTrashed();
    }

    public function ci(): BelongsTo
    {
        return $this->belongsTo(ClinicalInstructor::class, 'ci_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangPenempatanHistory::class, 'penempatan_id')->orderBy('occurred_at');
    }

    public function lembarPemantauan(): HasOne
    {
        return $this->hasOne(MagangLembarPemantauan::class, 'penempatan_id');
    }

    public function effectiveStatus(?Carbon $today = null): MagangPenempatanStatus
    {
        return MagangPenempatanStatus::resolve($this->status ?? MagangPenempatanStatus::Scheduled, $this->start_date, $this->end_date, $today);
    }

    public function isCancelled(): bool
    {
        return $this->status === MagangPenempatanStatus::Cancelled;
    }

    /**
     * Hanya periode yang belum dimulai yang boleh diubah.
     */
    public function isEditable(): bool
    {
        return $this->effectiveStatus() === MagangPenempatanStatus::Scheduled;
    }

    /**
     * Periode Terjadwal atau Aktif boleh dibatalkan; periode Selesai tetap sebagai histori.
     */
    public function isCancellable(): bool
    {
        return in_array($this->effectiveStatus(), [MagangPenempatanStatus::Scheduled, MagangPenempatanStatus::Active], true);
    }

    public function covers(Carbon $date): bool
    {
        return ! $this->isCancelled()
            && $date->copy()->startOfDay()->betweenIncluded($this->start_date->copy()->startOfDay(), $this->end_date->copy()->startOfDay());
    }

    public function overlaps(Carbon $start, Carbon $end): bool
    {
        return $this->start_date->lte($end) && $this->end_date->gte($start);
    }

    public function durationDays(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function periodLabel(): string
    {
        return 'Periode '.$this->period_number;
    }

    public function dateRange(): string
    {
        return self::formatRange($this->start_date, $this->end_date);
    }

    public function summaryLabel(): string
    {
        return $this->periodLabel().' · '.$this->dateRange().' · '.($this->ruangan?->name ?? '-').' / '.($this->ci?->name ?? '-');
    }

    /**
     * "01–10 Oktober 2026", "28 Oktober – 05 November 2026", atau rentang lintas tahun.
     */
    public static function formatRange(Carbon $start, Carbon $end): string
    {
        if ($start->isSameDay($end)) {
            return $start->translatedFormat('d F Y');
        }

        if ($start->isSameMonth($end)) {
            return $start->format('d').'–'.$end->translatedFormat('d F Y');
        }

        if ($start->isSameYear($end)) {
            return $start->translatedFormat('d F').' – '.$end->translatedFormat('d F Y');
        }

        return $start->translatedFormat('d F Y').' – '.$end->translatedFormat('d F Y');
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('magang_penempatan.status', '!=', MagangPenempatanStatus::Cancelled->value);
    }

    public function scopeCoveringDate(Builder $query, Carbon|string $date): Builder
    {
        $value = $date instanceof Carbon ? $date->toDateString() : $date;

        return $query->whereDate('magang_penempatan.start_date', '<=', $value)
            ->whereDate('magang_penempatan.end_date', '>=', $value);
    }

    /**
     * Filter berdasarkan status efektif (dihitung dari tanggal).
     */
    public function scopeWhereEffectiveStatus(Builder $query, MagangPenempatanStatus $status, ?Carbon $today = null): Builder
    {
        $date = ($today ?? Carbon::today())->toDateString();

        return match ($status) {
            MagangPenempatanStatus::Cancelled => $query->where('magang_penempatan.status', MagangPenempatanStatus::Cancelled->value),
            MagangPenempatanStatus::Scheduled => $query->valid()->whereDate('magang_penempatan.start_date', '>', $date),
            MagangPenempatanStatus::Active => $query->valid()->coveringDate($date),
            MagangPenempatanStatus::Completed => $query->valid()->whereDate('magang_penempatan.end_date', '<', $date),
        };
    }
}
