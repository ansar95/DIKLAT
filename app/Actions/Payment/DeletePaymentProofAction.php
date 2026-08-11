<?php

namespace App\Actions\Payment;

use App\Actions\Concerns\BaseAction;
use App\Services\Payment\PaymentService;

class DeletePaymentProofAction extends BaseAction
{
    public function __construct(
        protected PaymentService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->deleteProof((string) ($arguments[0] ?? ''));
    }
}
