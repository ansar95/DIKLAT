<?php

namespace Tests\Feature\Master;

use App\Livewire\MasterData\Services\Index;
use App\Models\Master\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_services_page_can_be_rendered(): void
    {
        Service::factory()->create([
            'name' => 'Penelitian',
            'code' => 'PEN',
        ]);

        $this->get(route('master-data.services'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Penelitian');
    }

    public function test_service_can_be_created_through_livewire(): void
    {
        Livewire::test(Index::class)
            ->call('openCreate')
            ->set([
                'name' => 'Layanan Baru',
                'code' => 'NEW',
                'description_field' => 'Deskripsi layanan',
                'sla_days' => 5,
                'is_active' => true,
                'sort_order' => 3,
            ])
            ->assertSet('name', 'Layanan Baru')
            ->assertSet('code', 'NEW')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('services', [
            'code' => 'NEW',
            'name' => 'Layanan Baru',
        ]);
    }

    public function test_service_validation_requires_name_and_code(): void
    {
        Livewire::test(Index::class)
            ->call('openCreate')
            ->set('name', '')
            ->set('code', '')
            ->call('save')
            ->assertHasErrors(['name', 'code']);
    }
}
