<?php

namespace App\Actions\Completion;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Completion\CompletionDecisionData;
use App\Services\Completion\ActivityCompletionService;

class DecideCompletionAction extends BaseAction
{
    public function __construct(
        protected ActivityCompletionService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$applicationId, $data] = [$arguments[0] ?? '', $arguments[1] ?? []];

        $dto = $data instanceof CompletionDecisionData
            ? $data
            : CompletionDecisionData::fromArray(is_array($data) ? $data : []);

        return $this->service->decide((string) $applicationId, $dto);
    }
}
