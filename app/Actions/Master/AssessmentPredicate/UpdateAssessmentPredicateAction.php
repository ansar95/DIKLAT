<?php

namespace App\Actions\Master\AssessmentPredicate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\AssessmentPredicateService;

class UpdateAssessmentPredicateAction extends BaseAction
{
    public function __construct(
        protected AssessmentPredicateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;

        return $this->service->update($id, $data);
    }
}
