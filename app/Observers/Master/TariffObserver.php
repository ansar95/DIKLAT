<?php

namespace App\Observers\Master;

use App\Observers\Concerns\BaseObserver;
use App\Models\Master\Tariff;
use App\Models\Master\TariffHistory;
use Illuminate\Database\Eloquent\Model;

class TariffObserver extends BaseObserver
{
    public function updated(Model $model): void
    {
        if (! $model instanceof Tariff) {
            return;
        }

        $tariff = $model;

        if (! $tariff->wasChanged(['amount', 'effective_date'])) {
            return;
        }

        TariffHistory::query()->create([
            'tariff_id' => $tariff->id,
            'service_id' => $tariff->service_id,
            'previous_amount' => $tariff->wasChanged('amount') ? $tariff->getOriginal('amount') : null,
            'new_amount' => $tariff->amount,
            'previous_effective_date' => $tariff->wasChanged('effective_date') ? $tariff->getOriginal('effective_date') : null,
            'new_effective_date' => $tariff->effective_date,
            'changed_at' => now(),
            'notes' => $tariff->notes,
        ]);
    }
}
