<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\DTOs\User\UserData;
use App\Services\User\UserService;
use Illuminate\Http\UploadedFile;

class CreateUserAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data, $avatar, $plainPassword] = [$arguments[0] ?? [], $arguments[1] ?? null, $arguments[2] ?? null];

        $dto = $data instanceof UserData ? $data : UserData::fromArray($data);

        return $this->service->createFromDto(
            $dto,
            $avatar instanceof UploadedFile ? $avatar : null,
            is_string($plainPassword) ? $plainPassword : null,
        );
    }
}
