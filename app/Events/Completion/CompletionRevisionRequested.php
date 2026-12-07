<?php

namespace App\Events\Completion;

use App\Events\Concerns\BaseEvent;
use App\Models\ActivityCompletion;

class CompletionRevisionRequested extends BaseEvent
{
    public function __construct(
        public ActivityCompletion $completion,
    ) {}
}
