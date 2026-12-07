<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangKehadiranStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keikutsertaan peserta pada jadwal orientasi. Baris tidak dihapus: peserta yang dikeluarkan
 * atau dipindahkan ditandai removed_at agar riwayat tetap utuh.
 */
class MagangOrientasiPeserta extends BaseModel
{
    public const REMOVAL_REMOVED = 'removed';

    public const REMOVAL_RESCHEDULED = 'rescheduled';

    protected $table = 'magang_orientasi_peserta';

    protected $fillable = [
        'orientasi_id',
        'peserta_id',
        'attendance_status',
        'attended_at',
        'notes',
        'attendance_recorded_by',
        'attendance_recorded_at',
        'added_by',
        'removed_at',
        'removal_type',
        'removal_reason',
        'removed_by',
        'rescheduled_from_id',
    ];

    protected function casts(): array
    {
        return [
            'attendance_status' => MagangKehadiranStatus::class,
            'attendance_recorded_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    public function orientasi(): BelongsTo
    {
        return $this->belongsTo(MagangOrientasi::class, 'orientasi_id')->withTrashed();
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_recorded_by');
    }

    public function remover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by');
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }

    public function attendance(): MagangKehadiranStatus
    {
        return $this->attendance_status ?? MagangKehadiranStatus::Pending;
    }

    public function attendedTime(): ?string
    {
        return filled($this->attended_at) ? substr((string) $this->attended_at, 0, 5) : null;
    }

    public function removalLabel(): ?string
    {
        return match ($this->removal_type) {
            self::REMOVAL_RESCHEDULED => 'Dijadwalkan ulang',
            self::REMOVAL_REMOVED => 'Dikeluarkan',
            default => null,
        };
    }
}
