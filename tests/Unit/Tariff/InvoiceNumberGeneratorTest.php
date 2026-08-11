<?php

namespace Tests\Unit\Tariff;

use App\Services\Tariff\InvoiceNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_configurable_invoice_number(): void
    {
        $generator = app(InvoiceNumberGenerator::class);

        $number = $generator->generate();

        $this->assertStringContainsString('DIKLAT/INV/'.now()->year.'/', $number);
    }
}
