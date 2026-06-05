<?php

declare(strict_types=1);

namespace Acme\Engine\Auth;

use Acme\Engine\Contracts\AuthProviderContract;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final class EmailPasswordProvider implements AuthProviderContract
{
    public function key(): string
    {
        return 'password';
    }

    public function label(): string
    {
        return 'Email + Password';
    }

    public function resolve(array $payload): array
    {
        $email = $payload['email'] ?? null;
        $password = $payload['password'] ?? null;
        if (! $email || ! $password) {
            throw new RuntimeException('Email and password required.');
        }
        $user = User::where('email', $email)->first();
        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            throw new RuntimeException('Invalid credentials.');
        }

        return ['email' => $user->email, 'name' => $user->name, 'external_id' => null];
    }
}
