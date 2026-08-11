<?php

namespace App\Events\Verification;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Support\Enums\DocumentVerificationStatus;

class DocumentVerified extends BaseEvent
{
    public function __construct(
        public Application $application,
        public ApplicationDocument $document,
        public DocumentVerificationStatus $status,
    ) {}
}
