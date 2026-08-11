<?php

namespace App\Actions\Payment;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Payment\PaymentSubmissionData;
use App\Services\Payment\PaymentService;
use Illuminate\Http\UploadedFile;

class SubmitPaymentProofAction extends BaseAction
{
    public function __construct(
        protected PaymentService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        $invoiceId = (string) ($arguments[0] ?? '');
        $data = $arguments[1] ?? [];
        $proof = $arguments[2] ?? null;
        $removeProof = (bool) ($arguments[3] ?? false);

        $dto = $data instanceof PaymentSubmissionData
            ? $data
            : PaymentSubmissionData::fromArray(is_array($data) ? $data : []);

        return $this->service->submit(
            $invoiceId,
            $dto,
            $proof instanceof UploadedFile ? $proof : null,
            $removeProof,
        );
    }
}
