<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\DTOs\User\UserData;
use App\Services\User\UserService;
use Illuminate\Http\UploadedFile;

class UpdateUserAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data, $avatar, $removeAvatar] = [
            $arguments[0] ?? null,
            $arguments[1] ?? [],
            $arguments[2] ?? null,
            (bool) ($arguments[3] ?? false),
        ];

        $dto = $data instanceof UserData ? $data : UserData::fromArray($data);

        return $this->service->updateFromDto(
            (string) $id,
            $dto,
            $avatar instanceof UploadedFile ? $avatar : null,
            $removeAvatar,
        );
    }
}
