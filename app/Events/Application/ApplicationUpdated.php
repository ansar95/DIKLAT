<?php

namespace App\Events\Application;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;

class ApplicationUpdated extends BaseEvent
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function __construct(
        public Application $application,
        public array $before = [],
        public array $after = [],
    ) {}
}
