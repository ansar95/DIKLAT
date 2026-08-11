<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use Database\Factories\Master\ServiceRequirementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequirement extends BaseModel
{
    /** @use HasFactory<ServiceRequirementFactory> */
    use HasFactory;

    protected $table = 'service_requirements';

    protected $fillable = [
        'service_id',
        'name',
        'code',
        'is_required',
        'allowed_mimes',
        'max_size_kb',
        'notes',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'max_size_kb' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): ServiceRequirementFactory
    {
        return ServiceRequirementFactory::new();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%");
        });
    }
}
