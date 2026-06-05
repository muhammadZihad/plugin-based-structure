<?php

declare(strict_types=1);

namespace Acme\AuthGoogle\Providers;

use Acme\Engine\Contracts\AuthProviderContract;

final class GoogleAuthProvider implements AuthProviderContract
{
    public function key(): string
    {
        return 'google';
    }

    public function label(): string
    {
        return 'Continue with Google';
    }

    /**
     * For Google, the actual identity resolution happens via OAuth redirect
     * (handled in GoogleOAuthController). This `resolve` is callable for
     * server-side flows that already have the verified profile.
     */
    public function resolve(array $payload): array
    {
        return [
            'email' => (string) ($payload['email'] ?? ''),
            'name' => $payload['name'] ?? null,
            'external_id' => $payload['id'] ?? null,
        ];
    }
}
