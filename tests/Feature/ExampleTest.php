<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        auth()->logout();

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('DIKLAT')
            ->assertSee('Masuk')
            ->assertSee('Buat Akun');
    }
}
