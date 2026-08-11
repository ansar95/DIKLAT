<?php

namespace Tests\Unit\Master;

use App\Models\Master\Service;
use App\Services\Master\ServiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_service(): void
    {
        $service = app(ServiceService::class)->create([
            'name' => 'Penelitian',
            'code' => 'PEN-TEST',
            'description' => 'Layanan uji',
            'sla_days' => 7,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->assertInstanceOf(Service::class, $service);
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'code' => 'PEN-TEST',
            'name' => 'Penelitian',
        ]);
    }

    public function test_it_toggles_service_active_status(): void
    {
        $record = Service::factory()->create(['is_active' => true]);

        $updated = app(ServiceService::class)->toggleActive($record->id);

        $this->assertFalse($updated->is_active);
    }

    public function test_it_soft_deletes_a_service(): void
    {
        $record = Service::factory()->create();

        app(ServiceService::class)->delete($record->id);

        $this->assertSoftDeleted('services', ['id' => $record->id]);
    }
}
