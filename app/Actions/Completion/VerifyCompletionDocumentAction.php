<?php

namespace App\Actions\Completion;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Completion\CompletionDocumentVerificationData;
use App\Services\Completion\ActivityCompletionService;

class VerifyCompletionDocumentAction extends BaseAction
{
    public function __construct(
        protected ActivityCompletionService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$applicationId, $data] = [$arguments[0] ?? '', $arguments[1] ?? []];

        $dto = $data instanceof CompletionDocumentVerificationData
            ? $data
            : CompletionDocumentVerificationData::fromArray(is_array($data) ? $data : []);

        return $this->service->verifyDocument((string) $applicationId, $dto);
    }
}
