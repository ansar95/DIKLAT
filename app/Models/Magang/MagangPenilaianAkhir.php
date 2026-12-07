<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\AssessmentPredicate;
use App\Models\User;
use App\Support\Enums\MagangAssessmentMethod;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penilaian akhir satu peserta: rekap seluruh periode penempatan → lembar pemantauan → monitoring.
 * Hasil monitoring tidak disalin; summary_snapshot hanya ringkasan per periode yang dibekukan saat finalisasi.
 */
class MagangPenilaianAkhir extends BaseModel
{
    protected $table = 'magang_penilaian_akhir';

    protected $fillable = [
        'peserta_id',
        'status',
        'method',
        'final_score',
        'predikat_id',
        'predikat_code',
        'predikat_name',
        'final_notes',
        'follow_up_summary',
        'summary_snapshot',
        'revision_count',
        'created_by',
        'updated_by',
        'finalized_at',
        'finalized_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => MagangPenilaianAkhirStatus::class,
            'method' => MagangAssessmentMethod::class,
            'final_score' => 'float',
            'summary_snapshot' => 'array',
            'revision_count' => 'integer',
            'finalized_at' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function predikat(): BelongsTo
    {
        return $this->belongsTo(AssessmentPredicate::class, 'predikat_id')->withTrashed();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangPenilaianAkhirHistory::class, 'penilaian_id')->orderBy('occurred_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isFinal(): bool
    {
        return $this->status === MagangPenilaianAkhirStatus::Completed;
    }

    public function scoreLabel(): string
    {
        return AssessmentPredicate::formatScore($this->final_score);
    }

    /**
     * Ringkasan hasil untuk riwayat dan modul berikutnya, contoh "B (85)" atau "Kualitatif".
     */
    public function resultLabel(): string
    {
        $parts = array_filter([
            $this->predikat_code,
            $this->final_score !== null ? ($this->predikat_code ? '('.$this->scoreLabel().')' : 'Nilai '.$this->scoreLabel()) : null,
        ]);

        return $parts !== [] ? implode(' ', $parts) : ($this->method?->label() ?? '—');
    }
}
