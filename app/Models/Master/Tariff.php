<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use App\Support\Enums\TariffCategory;
use Database\Factories\Master\TariffFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Tariff extends BaseModel
{
    /** @use HasFactory<TariffFactory> */
    use HasFactory;

    protected $table = 'tariffs';

    protected $fillable = [
        'service_id',
        'category',
        'code',
        'name',
        'amount',
        'bank_account_id',
        'effective_date',
        'end_date',
        'is_active',
        'notes',
    ];

    protected $attributes = [
        'category' => 'application',
    ];

    protected function casts(): array
    {
        return [
            'category' => TariffCategory::class,
            'amount' => 'decimal:2',
            'effective_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): TariffFactory
    {
        return TariffFactory::new();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TariffHistory::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInternship(Builder $query): Builder
    {
        return $query->where('category', TariffCategory::Internship->value);
    }

    /**
     * Tarif yang berlaku pada tanggal tertentu (default hari ini).
     */
    public function scopeEffective(Builder $query, ?Carbon $date = null): Builder
    {
        $day = ($date ?? now())->toDateString();

        return $query
            ->whereDate('effective_date', '<=', $day)
            ->where(fn (Builder $builder) => $builder->whereNull('end_date')->orWhereDate('end_date', '>=', $day));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhereHas('service', function (Builder $service) use ($term) {
                    $service->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
        });
    }

    public function displayName(): string
    {
        return $this->name ?: ($this->relationLoaded('service') ? ($this->service?->name ?? '-') : '-');
    }

    public function isEffective(?Carbon $date = null): bool
    {
        $day = ($date ?? now())->copy()->startOfDay();

        return $this->effective_date !== null
            && $this->effective_date->lte($day)
            && ($this->end_date === null || $this->end_date->gte($day));
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->amount, 0, ',', '.');
    }
}
