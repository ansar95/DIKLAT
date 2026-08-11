<?php

namespace App\Actions\Payment;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Payment\PaymentVerificationData;
use App\Services\Payment\PaymentVerificationService;

class VerifyPaymentAction extends BaseAction
{
    public function __construct(
        protected PaymentVerificationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        $submissionId = (string) ($arguments[0] ?? '');
        $data = $arguments[1] ?? [];

        $dto = $data instanceof PaymentVerificationData
            ? $data
            : PaymentVerificationData::fromArray(is_array($data) ? $data : []);

        return $this->service->verify($submissionId, $dto);
    }
}
