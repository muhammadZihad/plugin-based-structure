<?php

declare(strict_types=1);

namespace Acme\Engine\Contracts;

interface AuthProviderContract
{
    /** Stable key (e.g. 'password', 'google'). */
    public function key(): string;

    public function label(): string;

    /**
     * Resolve an identity from provider-specific payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array{email: string, name: ?string, external_id: ?string}
     */
    public function resolve(array $payload): array;
}
