<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Controllers\Api;

use Acme\Engine\Auth\AuthManager;
use Acme\Engine\Http\Requests\LoginRequest;
use Acme\Engine\Http\Requests\RegisterRequest;
use Acme\Engine\Registries\AuthProviderRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthManager $auth,
        private readonly AuthProviderRegistry $providers,
    ) {}

    /** Engine iterates the auth provider registry — never names a specific module. */
    public function methods(): JsonResponse
    {
        return response()->json([
            'methods' => array_map(
                fn ($p) => ['key' => $p->key(), 'label' => $p->label()],
                $this->providers->all(),
            ),
        ]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->register(
            (string) $request->input('email'),
            (string) $request->input('name'),
            (string) $request->input('password'),
        );
        $token = $user->createToken('storefront')->plainTextToken;

        return response()->json(['user' => ['id' => $user->id, 'email' => $user->email, 'name' => $user->name], 'token' => $token]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $identity = $this->providers->get('password')->resolve($request->only(['email', 'password']));
        $result = $this->auth->resolveAndIssueToken($identity['email'], $identity['name']);

        return response()->json([
            'user' => ['id' => $result['user']->id, 'email' => $result['user']->email, 'name' => $result['user']->name],
            'token' => $result['token'],
        ]);
    }
}
