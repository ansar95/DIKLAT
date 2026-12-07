<?php

namespace App\Services\Master;

use App\Models\Master\Tariff;
use App\Models\Master\TariffHistory;
use App\Repositories\Master\TariffRepository;
use App\Services\Concerns\MasterService;
use App\Support\Enums\TariffCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TariffService extends MasterService
{
    public function __construct(
        TariffRepository $repository,
    ) {
        parent::__construct($repository);
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $prepared = $this->prepare($data);
            $tariff = $this->repository->create($prepared);

            $this->recordHistory(
                $tariff,
                null,
                (string) $tariff->amount,
                null,
                $tariff->effective_date?->toDateString(),
                $prepared['notes'] ?? null,
            );

            return $tariff;
        });
    }

    public function update(string $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data) {
            /** @var Tariff $existing */
            $existing = $this->repository->findOrFail($id);
            $prepared = $this->prepare($data, $id);

            $previousAmount = (string) $existing->amount;
            $previousEffectiveDate = $existing->effective_date?->toDateString();
            $newAmount = (string) ($prepared['amount'] ?? $existing->amount);
            $newEffectiveDate = $prepared['effective_date'] ?? $previousEffectiveDate;

            $amountChanged = array_key_exists('amount', $prepared) && $previousAmount !== $newAmount;
            $dateChanged = array_key_exists('effective_date', $prepared) && $previousEffectiveDate !== $newEffectiveDate;

            $tariff = $existing->updateQuietly($prepared) ? $existing->refresh() : $existing;

            if ($amountChanged || $dateChanged) {
                $this->recordHistory(
                    $tariff,
                    $amountChanged ? $previousAmount : null,
                    $newAmount,
                    $amountChanged ? $previousEffectiveDate : null,
                    $dateChanged ? $newEffectiveDate : null,
                    $prepared['notes'] ?? null,
                );
            }

            return $tariff;
        });
    }

    protected function prepare(array $data, ?string $id = null): array
    {
        if (($data['category'] ?? null) === TariffCategory::Internship->value) {
            $data['service_id'] = null;
        }

        foreach (['service_id', 'code', 'name', 'bank_account_id', 'end_date'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }

    protected function recordHistory(
        Tariff $tariff,
        ?string $previousAmount,
        ?string $newAmount,
        ?string $previousEffectiveDate,
        ?string $newEffectiveDate,
        ?string $notes = null,
    ): void {
        TariffHistory::query()->create([
            'tariff_id' => $tariff->id,
            'service_id' => $tariff->service_id,
            'previous_amount' => $previousAmount,
            'new_amount' => $newAmount ?? $tariff->amount,
            'previous_effective_date' => $previousEffectiveDate,
            'new_effective_date' => $newEffectiveDate ?? $tariff->effective_date,
            'changed_at' => now(),
            'notes' => $notes,
        ]);
    }
}
