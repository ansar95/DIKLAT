<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangPemantauanStatus;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Lembar pemantauan satu periode penempatan. Data peserta, periode, ruangan, dan CI selalu dibaca dari penempatan.
 */
class MagangLembarPemantauan extends BaseModel
{
    protected $table = 'magang_lembar_pemantauan';

    protected $fillable = [
        'penempatan_id',
        'peserta_id',
        'status',
        'aspects',
        'general_notes',
        'created_by',
        'completed_at',
        'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => MagangPemantauanStatus::class,
            'aspects' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(MagangPenempatan::class, 'penempatan_id')->withTrashed();
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MagangPemantauanEntry::class, 'lembar_id')
            ->orderBy('monitoring_date')
            ->orderBy('created_at');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangPemantauanHistory::class, 'lembar_id')->orderBy('occurred_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === MagangPemantauanStatus::Completed;
    }

    /**
     * Aspek snapshot lembar, terurut.
     *
     * @return Collection<int, array{aspek_id: ?string, code: string, name: string, type: MonitoringAssessmentType, options: list<string>, min: ?float, max: ?float, required: bool, sort_order: int, description: ?string}>
     */
    public function aspectDefinitions(): Collection
    {
        return collect($this->aspects ?? [])
            ->map(fn (array $aspect) => array_merge($aspect, [
                'aspek_id' => $aspect['aspek_id'] ?? null,
                'type' => MonitoringAssessmentType::tryFrom((string) ($aspect['type'] ?? '')) ?? MonitoringAssessmentType::Note,
                'options' => array_values($aspect['options'] ?? []),
                'min' => isset($aspect['min']) ? (float) $aspect['min'] : null,
                'max' => isset($aspect['max']) ? (float) $aspect['max'] : null,
                'required' => (bool) ($aspect['required'] ?? false),
                'sort_order' => (int) ($aspect['sort_order'] ?? 0),
                'description' => $aspect['description'] ?? null,
            ]))
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * Ada monitoring yang ditandai perlu tindak lanjut. Membutuhkan relasi entries.
     */
    public function needsFollowUp(): bool
    {
        return $this->entries->contains(fn (MagangPemantauanEntry $entry) => $entry->needs_follow_up);
    }
}
