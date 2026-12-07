<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangSeminarJadwalData;
use App\Services\Magang\MagangSeminarJadwalService;

class SaveMagangSeminarJadwalAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarJadwalService $service,
    ) {}

    /**
     * Argumen: MagangSeminarJadwalData $data, ?string $jadwalId (null = buat baru), bool $publish.
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangSeminarJadwalData $data */
        $data = $arguments[0];
        $id = $arguments[1] ?? null;

        return filled($id)
            ? $this->service->update((string) $id, $data)
            : $this->service->create($data, (bool) ($arguments[2] ?? false));
    }
}
