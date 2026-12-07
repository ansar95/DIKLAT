<?php

namespace App\Actions\Master\AssessmentPredicate;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\AssessmentPredicateService;

class DeleteAssessmentPredicateAction extends BaseAction
{
    public function __construct(
        protected AssessmentPredicateService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;

        return $this->service->delete($id);
    }
}
