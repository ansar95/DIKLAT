<?php

namespace App\Actions\Verification;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Verification\DocumentVerificationData;
use App\Services\Verification\VerificationService;

class VerifyDocumentAction extends BaseAction
{
    public function __construct(
        protected VerificationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$applicationId, $data] = [$arguments[0] ?? '', $arguments[1] ?? []];

        $dto = $data instanceof DocumentVerificationData
            ? $data
            : DocumentVerificationData::fromArray(is_array($data) ? $data : []);

        return $this->service->verifyDocument((string) $applicationId, $dto);
    }
}
