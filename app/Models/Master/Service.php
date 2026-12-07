<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use App\Support\Enums\RequirementCategory;
use Database\Factories\Master\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends BaseModel
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $table = 'services';

    protected $fillable = [
        'name',
        'code',
        'description',
        'sla_days',
        'is_active',
        'icon',
        'badge_color',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sla_days' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): ServiceFactory
    {
        return ServiceFactory::new();
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(ServiceRequirement::class)
            ->where('category', RequirementCategory::Application->value);
    }

    public function postActivityRequirements(): HasMany
    {
        return $this->hasMany(ServiceRequirement::class)
            ->where('category', RequirementCategory::PostActivity->value);
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    public function letterTemplates(): HasMany
    {
        return $this->hasMany(LetterTemplate::class);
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
