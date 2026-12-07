<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSuratMasukService;

class DeleteMagangSuratMasukAction extends BaseAction
{
    public function __construct(
        protected MagangSuratMasukService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        $this->service->delete((string) ($arguments[0] ?? ''));

        return true;
    }
}
