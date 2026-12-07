<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aspek lembar pemantauan magang (Kehadiran, Pakaian, ...). Perubahan master tidak memengaruhi
 * lembar lama karena aspek disalin sebagai snapshot saat lembar dibuat.
 */
class MonitoringAspect extends BaseModel
{
    protected $table = 'magang_aspek_pemantauan';

    protected $fillable = [
        'code',
        'name',
        'assessment_type',
        'options',
        'min_score',
        'max_score',
        'sort_order',
        'is_required',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'assessment_type' => MonitoringAssessmentType::class,
            'options' => 'array',
            'min_score' => 'float',
            'max_score' => 'float',
            'sort_order' => 'integer',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Definisi aspek yang disimpan pada lembar pemantauan.
     *
     * @return array{aspek_id: string, code: string, name: string, type: string, options: list<string>, min: ?float, max: ?float, required: bool, sort_order: int, description: ?string}
     */
    public function toSnapshot(): array
    {
        return [
            'aspek_id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->assessment_type->value,
            'options' => array_values($this->options ?? []),
            'min' => $this->min_score,
            'max' => $this->max_score,
            'required' => $this->is_required,
            'sort_order' => $this->sort_order,
            'description' => $this->description,
        ];
    }
}
