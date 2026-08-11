<?php

namespace App\Actions\Application;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Application\ApplicationData;
use App\Services\Application\ApplicationService;

class SubmitApplicationAction extends BaseAction
{
    public function __construct(
        protected ApplicationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        // Mode 1: submit existing draft by id
        if (is_string($arguments[0] ?? null) && ! is_array($arguments[0])) {
            return $this->service->submit($arguments[0]);
        }

        // Mode 2: save payload then submit
        [$data, $documents, $id] = [
            $arguments[0] ?? [],
            $arguments[1] ?? [],
            $arguments[2] ?? null,
        ];

        $dto = $data instanceof ApplicationData
            ? $data
            : ApplicationData::fromArray($data);

        return $this->service->saveAndSubmit($dto, is_array($documents) ? $documents : [], $id);
    }
}
