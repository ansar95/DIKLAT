<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use App\Support\Enums\LetterType;
use Database\Factories\Master\LetterTemplateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterTemplate extends BaseModel
{
    /** @use HasFactory<LetterTemplateFactory> */
    use HasFactory;

    protected $table = 'letter_templates';

    protected $fillable = [
        'service_id',
        'letter_type',
        'name',
        'body',
        'version',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'letter_type' => LetterType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): LetterTemplateFactory
    {
        return LetterTemplateFactory::new();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfLetterType(Builder $query, LetterType $type): Builder
    {
        return $query->where('letter_type', $type->value);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where('name', 'like', "%{$term}%");
    }
}
