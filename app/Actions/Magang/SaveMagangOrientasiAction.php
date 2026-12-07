<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangOrientasiData;
use App\Services\Magang\MagangOrientasiService;

class SaveMagangOrientasiAction extends BaseAction
{
    public function __construct(
        protected MagangOrientasiService $service,
    ) {}

    /**
     * Argumen: MagangOrientasiData $data, ?string $orientasiId (null = buat baru), bool $publish.
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangOrientasiData $data */
        $data = $arguments[0];
        $id = $arguments[1] ?? null;

        return filled($id)
            ? $this->service->update((string) $id, $data)
            : $this->service->create($data, (bool) ($arguments[2] ?? false));
    }
}
