<?php

namespace Tests\Unit\Master;

use App\Models\Master\Service;
use App\Models\Master\Tariff;
use App\Services\Master\TariffService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TariffServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_history_when_tariff_is_created(): void
    {
        $service = Service::factory()->create();

        $tariff = app(TariffService::class)->create([
            'service_id' => $service->id,
            'amount' => 150000,
            'effective_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('tariff_histories', [
            'tariff_id' => $tariff->id,
            'new_amount' => 150000,
        ]);
    }

    public function test_it_records_history_when_amount_changes(): void
    {
        $service = Service::factory()->create();
        $tariff = Tariff::factory()->create([
            'service_id' => $service->id,
            'amount' => 100000,
            'effective_date' => '2026-01-01',
        ]);

        app(TariffService::class)->update($tariff->id, [
            'amount' => 175000,
            'effective_date' => '2026-02-01',
        ]);

        $this->assertDatabaseHas('tariff_histories', [
            'tariff_id' => $tariff->id,
            'previous_amount' => 100000,
            'new_amount' => 175000,
        ]);
    }
}
