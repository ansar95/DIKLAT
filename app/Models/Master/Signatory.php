<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use Database\Factories\Master\SignatoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Signatory extends BaseModel
{
    /** @use HasFactory<SignatoryFactory> */
    use HasFactory;

    protected $table = 'signatories';

    protected $fillable = [
        'name',
        'nip',
        'position',
        'signature_path',
        'stamp_path',
        'is_active',
        'valid_from',
        'valid_until',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    protected static function newFactory(): SignatoryFactory
    {
        return SignatoryFactory::new();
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
                ->orWhere('nip', 'like', "%{$term}%")
                ->orWhere('position', 'like', "%{$term}%");
        });
    }
}
