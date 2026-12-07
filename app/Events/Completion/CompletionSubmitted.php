<?php

namespace App\Events\Completion;

use App\Events\Concerns\BaseEvent;
use App\Models\ActivityCompletion;

class CompletionSubmitted extends BaseEvent
{
    public function __construct(
        public ActivityCompletion $completion,
    ) {}
}
