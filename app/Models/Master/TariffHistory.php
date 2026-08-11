<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use Database\Factories\Master\TariffHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TariffHistory extends BaseModel
{
    /** @use HasFactory<TariffHistoryFactory> */
    use HasFactory;

    protected $table = 'tariff_histories';

    protected $fillable = [
        'tariff_id',
        'service_id',
        'previous_amount',
        'new_amount',
        'previous_effective_date',
        'new_effective_date',
        'changed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'previous_amount' => 'decimal:2',
            'new_amount' => 'decimal:2',
            'previous_effective_date' => 'date',
            'new_effective_date' => 'date',
            'changed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): TariffHistoryFactory
    {
        return TariffHistoryFactory::new();
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
