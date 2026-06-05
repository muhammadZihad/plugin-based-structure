<?php

declare(strict_types=1);

namespace Acme\Engine\ModuleRuntime;

use RuntimeException;

final class IncompatibleModuleException extends RuntimeException
{
    public function __construct(string $name, string $requiredRange, string $engineVersion)
    {
        parent::__construct(
            "Module [{$name}] requires engine {$requiredRange} but engine is {$engineVersion}."
        );
    }
}
