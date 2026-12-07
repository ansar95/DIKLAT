<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\ClinicalInstructor;
use App\Models\User;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Satu kali monitoring dalam periode penempatan. CI disalin dari penempatan saat entry dibuat.
 */
class MagangPemantauanEntry extends BaseModel
{
    protected $table = 'magang_pemantauan_entries';

    protected $fillable = [
        'lembar_id',
        'monitoring_date',
        'ci_id',
        'result_notes',
        'follow_up',
        'needs_follow_up',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'monitoring_date' => 'date',
            'needs_follow_up' => 'boolean',
        ];
    }

    public function lembar(): BelongsTo
    {
        return $this->belongsTo(MagangLembarPemantauan::class, 'lembar_id');
    }

    public function ci(): BelongsTo
    {
        return $this->belongsTo(ClinicalInstructor::class, 'ci_id')->withTrashed();
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(MagangPemantauanNilai::class, 'entry_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Nilai tersimpan per kode aspek. Membutuhkan relasi nilai.
     *
     * @return Collection<string, MagangPemantauanNilai>
     */
    public function valuesByCode(): Collection
    {
        return $this->nilai->keyBy('aspect_code');
    }

    public function filledCount(): int
    {
        return $this->nilai->filter(fn (MagangPemantauanNilai $nilai) => filled($nilai->value))->count();
    }

    /**
     * Ada aspek Ya/Tidak yang bernilai Tidak.
     */
    public function hasUnmetAspect(): bool
    {
        return $this->nilai->contains(fn (MagangPemantauanNilai $nilai) => $nilai->assessment_type === MonitoringAssessmentType::YesNo && $nilai->value === 'no');
    }
}
