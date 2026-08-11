<?php

namespace App\Actions\Approval;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Approval\ApprovalDecisionData;
use App\Services\Approval\ApprovalService;

class DecideApprovalAction extends BaseAction
{
    public function __construct(
        protected ApprovalService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        $applicationId = (string) ($arguments[0] ?? '');
        $data = $arguments[1] ?? [];

        $dto = $data instanceof ApprovalDecisionData
            ? $data
            : ApprovalDecisionData::fromArray(is_array($data) ? $data : []);

        return $this->service->decide($applicationId, $dto);
    }
}
