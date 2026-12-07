<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\MonitoringAspect;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai satu aspek pada satu entry monitoring, dengan snapshot kode/nama/tipe aspek.
 */
class MagangPemantauanNilai extends BaseModel
{
    protected $table = 'magang_pemantauan_nilai';

    protected $fillable = [
        'entry_id',
        'aspek_id',
        'aspect_code',
        'aspect_name',
        'assessment_type',
        'value',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'assessment_type' => MonitoringAssessmentType::class,
            'sort_order' => 'integer',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(MagangPemantauanEntry::class, 'entry_id');
    }

    public function aspek(): BelongsTo
    {
        return $this->belongsTo(MonitoringAspect::class, 'aspek_id')->withTrashed();
    }

    public function displayValue(): string
    {
        return $this->assessment_type->displayValue($this->value);
    }
}
