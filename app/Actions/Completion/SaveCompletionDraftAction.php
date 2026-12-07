<?php

namespace App\Actions\Completion;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Completion\ActivityCompletionData;
use App\Services\Completion\ActivityCompletionService;

class SaveCompletionDraftAction extends BaseAction
{
    public function __construct(
        protected ActivityCompletionService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$applicationId, $data, $files] = [$arguments[0] ?? '', $arguments[1] ?? [], $arguments[2] ?? []];

        $dto = $data instanceof ActivityCompletionData
            ? $data
            : ActivityCompletionData::fromArray(is_array($data) ? $data : []);

        return $this->service->saveDraft((string) $applicationId, $dto, is_array($files) ? $files : []);
    }
}
