<?php

namespace App\Events\Tariff;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;
use App\Models\Invoice;

class TariffDetermined extends BaseEvent
{
    public function __construct(
        public Application $application,
        public Invoice $invoice,
    ) {}
}
