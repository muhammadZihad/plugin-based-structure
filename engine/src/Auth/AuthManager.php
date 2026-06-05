<?php

declare(strict_types=1);

namespace Acme\Engine\Auth;

use Illuminate\Support\Facades\Hash;

final class AuthManager
{
    /**
     * Find or create a user by email and issue an API token.
     *
     * @return array{user: User, token: string}
     */
    public function resolveAndIssueToken(string $email, ?string $name, ?string $externalProvider = null, ?string $externalId = null): array
    {
        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->name = $name ?? $email;
            $user->external_provider = $externalProvider;
            $user->external_id = $externalId;
            $user->save();
        }
        $token = $user->createToken('storefront')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function register(string $email, string $name, string $password): User
    {
        $user = User::create([
            'email' => $email,
            'name' => $name,
            'password' => Hash::make($password),
        ]);

        return $user;
    }
}
