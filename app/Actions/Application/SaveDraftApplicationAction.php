<?php

namespace App\Actions\Application;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Application\ApplicationData;
use App\Services\Application\ApplicationService;

class SaveDraftApplicationAction extends BaseAction
{
    public function __construct(
        protected ApplicationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data, $documents, $id] = [
            $arguments[0] ?? [],
            $arguments[1] ?? [],
            $arguments[2] ?? null,
        ];

        $dto = $data instanceof ApplicationData
            ? $data
            : ApplicationData::fromArray($data);

        return $this->service->saveDraft($dto, is_array($documents) ? $documents : [], $id);
    }
}
