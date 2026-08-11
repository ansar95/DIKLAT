<?php

namespace App\Events\Concerns;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class BaseEvent
{
    use Dispatchable;
    use SerializesModels;
}
