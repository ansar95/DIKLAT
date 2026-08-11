<?php

namespace App\DTOs\Concerns;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseDto implements Arrayable
{
    abstract public function toArray(): array;

    abstract public static function fromArray(array $data): static;

    public static function fromRequest(FormRequest $request): static
    {
        return static::fromArray($request->validated());
    }
}
