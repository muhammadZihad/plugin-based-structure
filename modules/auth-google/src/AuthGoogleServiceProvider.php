<?php

declare(strict_types=1);

namespace Acme\AuthGoogle;

use Acme\AuthGoogle\Providers\GoogleAuthProvider;
use Acme\Engine\Registries\AuthProviderRegistry;
use Illuminate\Support\ServiceProvider;

final class AuthGoogleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(AuthProviderRegistry::class)
            ->register('google', GoogleAuthProvider::class);

        // Inject Socialite credentials at runtime so app-host doesn't need to know about Google.
        $this->app->afterResolving('config', function ($config): void {
            $config->set('services.google', [
                'client_id' => env('GOOGLE_CLIENT_ID'),
                'client_secret' => env('GOOGLE_CLIENT_SECRET'),
                'redirect' => env('GOOGLE_REDIRECT_URI', 'http://localhost:8000/api/modules/google/callback'),
            ]);
        });
        // Resolve config now (already created), then set the key:
        $cfg = $this->app['config'];
        $cfg->set('services.google', [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect' => env('GOOGLE_REDIRECT_URI', 'http://localhost:8000/api/modules/google/callback'),
        ]);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
    }
}
