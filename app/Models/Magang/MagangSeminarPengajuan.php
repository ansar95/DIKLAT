<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangSeminarJadwalStatus;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pilihan & pengajuan seminar (opsional) seorang peserta. Satu peserta dapat memiliki banyak baris
 * (mis. pengajuan baru setelah ditolak); hanya satu yang berlaku (is_current). Baris lama tidak dihapus.
 */
class MagangSeminarPengajuan extends BaseModel
{
    public const OPTION_YES = 'yes';

    public const OPTION_NO = 'no';

    protected $table = 'magang_seminar_pengajuan';

    protected $fillable = [
        'peserta_id',
        'is_current',
        'option',
        'status',
        'title',
        'notes',
        'chosen_at',
        'chosen_by',
        'submitted_at',
        'submitted_by',
        'revision_count',
        'revision_notes',
        'revision_requested_at',
        'revision_requested_by',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'rejected_at',
        'rejected_by',
        'completed_at',
        'score',
        'predicate',
        'score_notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'status' => MagangSeminarStatus::class,
            'chosen_at' => 'datetime',
            'submitted_at' => 'datetime',
            'revision_count' => 'integer',
            'revision_requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'completed_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    /**
     * Seluruh keikutsertaan jadwal (termasuk yang dibatalkan, dikeluarkan, atau dijadwalkan ulang).
     */
    public function keikutsertaan(): HasMany
    {
        return $this->hasMany(MagangSeminarJadwalPeserta::class, 'pengajuan_id')->latest('created_at');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangSeminarHistory::class, 'pengajuan_id')
            ->orderBy('occurred_at')
            ->orderBy('created_at');
    }

    public function chooser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chosen_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function revisionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revision_requested_by');
    }

    public function isParticipating(): bool
    {
        return $this->option === self::OPTION_YES;
    }

    public function optionLabel(): string
    {
        return $this->isParticipating() ? 'Ya, mengikuti seminar' : 'Tidak mengikuti seminar';
    }

    public function isEditable(): bool
    {
        return $this->isParticipating() && $this->status?->isEditable() === true;
    }

    public function isSchedulable(): bool
    {
        return $this->isParticipating() && $this->status?->isSchedulable() === true;
    }

    /**
     * Keikutsertaan paling relevan: jadwal aktif, lalu jadwal selesai terakhir. Membutuhkan relasi keikutsertaan.jadwal.
     */
    public function currentKeikutsertaan(): ?MagangSeminarJadwalPeserta
    {
        $rows = $this->keikutsertaan->filter(fn (MagangSeminarJadwalPeserta $row) => $row->isActive() && $row->jadwal);

        return $rows->first(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->isActive())
            ?? $rows->first(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->status === MagangSeminarJadwalStatus::Completed
                && $row->attendance() === MagangKehadiranStatus::Present)
            ?? $rows->filter(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->status === MagangSeminarJadwalStatus::Completed)
                ->sortByDesc(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->date?->format('Y-m-d').$row->jadwal->startTime())
                ->first();
    }
}
