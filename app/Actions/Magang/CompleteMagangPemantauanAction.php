<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangPemantauanService;

class CompleteMagangPemantauanAction extends BaseAction
{
    public function __construct(
        protected MagangPemantauanService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$penempatanId] = $arguments;

        return $this->service->completeSheet($penempatanId);
    }
}
