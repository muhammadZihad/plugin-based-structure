<?php

declare(strict_types=1);

namespace Acme\AuthGoogle\Http\Controllers;

use Acme\Engine\Auth\AuthManager;
use Acme\Engine\Registries\AuthProviderRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Socialite\Facades\Socialite;

final class GoogleOAuthController extends Controller
{
    public function __construct(
        private readonly AuthManager $auth,
        private readonly AuthProviderRegistry $providers,
    ) {}

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function callback(Request $request)
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $identity = $this->providers->get('google')->resolve([
            'email' => $googleUser->getEmail(),
            'name' => $googleUser->getName(),
            'id' => $googleUser->getId(),
        ]);

        $result = $this->auth->resolveAndIssueToken(
            email: $identity['email'],
            name: $identity['name'],
            externalProvider: 'google',
            externalId: $identity['external_id'],
        );

        // Redirect to the storefront with the token in the query string.
        $storefront = (string) (env('STOREFRONT_URL') ?? 'http://localhost:3000');

        return redirect()->away($storefront.'/login/callback?token='.urlencode($result['token']).'&email='.urlencode($result['user']->email));
    }
}
