<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangOrientasiStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Jadwal orientasi magang yang ditentukan DIKLAT. Satu jadwal dapat diikuti banyak peserta
 * dari berbagai institusi. Data jadwal tidak dihapus; pembatalan mengubah status saja.
 */
class MagangOrientasi extends BaseModel
{
    protected $table = 'magang_orientasi';

    protected $fillable = [
        'code',
        'title',
        'date',
        'start_time',
        'end_time',
        'location',
        'notes',
        'status',
        'created_by',
        'updated_by',
        'scheduled_at',
        'scheduled_by',
        'completed_at',
        'completed_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => MagangOrientasiStatus::class,
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Peserta aktif pada jadwal ini (tidak termasuk yang dikeluarkan/dipindahkan).
     */
    public function peserta(): BelongsToMany
    {
        return $this->belongsToMany(MagangPeserta::class, 'magang_orientasi_peserta', 'orientasi_id', 'peserta_id')
            ->wherePivotNull('removed_at')
            ->wherePivotNull('deleted_at')
            ->withPivot(['id', 'attendance_status', 'attended_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * Seluruh riwayat keikutsertaan, termasuk peserta yang dikeluarkan/dipindahkan.
     */
    public function keikutsertaan(): HasMany
    {
        return $this->hasMany(MagangOrientasiPeserta::class, 'orientasi_id');
    }

    public function keikutsertaanAktif(): HasMany
    {
        return $this->hasMany(MagangOrientasiPeserta::class, 'orientasi_id')->whereNull('removed_at');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangOrientasiHistory::class, 'orientasi_id')
            ->orderBy('occurred_at')
            ->orderBy('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isActive(): bool
    {
        return $this->status?->isActive() === true;
    }

    public function isEditable(): bool
    {
        return $this->isActive();
    }

    /**
     * Kehadiran dicatat pada jadwal yang sudah diterbitkan dan tanggalnya sudah tiba.
     */
    public function allowsAttendance(): bool
    {
        return $this->status === MagangOrientasiStatus::Scheduled && ! $this->date->isFuture();
    }

    public function startTime(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function endTime(): string
    {
        return substr((string) $this->end_time, 0, 5);
    }

    public function timeRange(): string
    {
        $zone = (string) config('diklat.magang.orientation.timezone_label', 'WITA');

        return str_replace(':', '.', $this->startTime()).' – '.str_replace(':', '.', $this->endTime()).($zone !== '' ? ' '.$zone : '');
    }

    public function formattedDate(bool $withDay = true): string
    {
        return $this->date?->translatedFormat($withDay ? 'l, d F Y' : 'd F Y') ?? '-';
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d').' '.$this->startTime());
    }

    /**
     * Rentang waktu dua jadwal pada tanggal yang sama saling beririsan.
     */
    public function overlaps(self $other): bool
    {
        return $this->date->isSameDay($other->date)
            && $this->startTime() < $other->endTime()
            && $other->startTime() < $this->endTime();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('code', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhereHas('keikutsertaanAktif.peserta', fn (Builder $peserta) => $peserta
                    ->where('full_name', 'like', "%{$term}%")
                    ->orWhere('registration_number', 'like', "%{$term}%"));
        });
    }
}
