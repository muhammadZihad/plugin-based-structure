<?php

declare(strict_types=1);

namespace Acme\Engine\Registries;

use Acme\Engine\Contracts\AuthProviderContract;
use RuntimeException;

final class AuthProviderRegistry
{
    /** @var array<string, class-string<AuthProviderContract>> */
    private array $providers = [];

    public function register(string $key, string $class): void
    {
        $this->providers[$key] = $class;
    }

    /** @return list<AuthProviderContract> */
    public function all(): array
    {
        return array_values(array_map(fn ($c) => app($c), $this->providers));
    }

    public function get(string $key): AuthProviderContract
    {
        if (! isset($this->providers[$key])) {
            throw new RuntimeException("Auth provider [{$key}] not registered.");
        }

        return app($this->providers[$key]);
    }

    public function has(string $key): bool
    {
        return isset($this->providers[$key]);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->providers);
    }
}
