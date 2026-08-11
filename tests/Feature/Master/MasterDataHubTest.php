<?php

namespace Tests\Feature\Master;

use App\Livewire\MasterData\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_hub_page_is_accessible(): void
    {
        $this->get(route('master-data.index'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Master Data');
    }
}
