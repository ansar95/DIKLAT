<?php

namespace App\Events\Payment;

use App\Events\Concerns\BaseEvent;
use App\Models\PaymentSubmission;

class PaymentProofSubmitted extends BaseEvent
{
    public function __construct(
        public PaymentSubmission $submission,
    ) {}
}
