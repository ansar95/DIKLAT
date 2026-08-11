<?php

namespace App\Actions\Concerns;

abstract class BaseAction
{
    abstract public function execute(mixed ...$arguments): mixed;

    public function __invoke(mixed ...$arguments): mixed
    {
        return $this->execute(...$arguments);
    }
}
