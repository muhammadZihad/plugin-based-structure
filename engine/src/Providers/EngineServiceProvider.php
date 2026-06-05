<?php

declare(strict_types=1);

namespace Acme\Engine\Providers;

use Acme\Engine\Auth\AuthManager;
use Acme\Engine\Auth\EmailPasswordProvider;
use Acme\Engine\ModuleRuntime\ModuleRuntime;
use Acme\Engine\Payments\CashOnDeliveryGateway;
use Acme\Engine\Registries\AuthProviderRegistry;
use Acme\Engine\Registries\PaymentGatewayRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class EngineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Registries — singletons so modules can register into the same instance
        $this->app->singleton(PaymentGatewayRegistry::class);
        $this->app->singleton(AuthProviderRegistry::class);
        $this->app->singleton(AuthManager::class);

        // Defaults the engine ships with
        $this->app->afterResolving(PaymentGatewayRegistry::class, function (PaymentGatewayRegistry $r): void {
            $r->register('cod', CashOnDeliveryGateway::class);
        });
        $this->app->afterResolving(AuthProviderRegistry::class, function (AuthProviderRegistry $r): void {
            $r->register('password', EmailPasswordProvider::class);
        });

        // Force resolution so defaults are registered before module providers run
        $this->app->make(PaymentGatewayRegistry::class);
        $this->app->make(AuthProviderRegistry::class);

        // Module runtime — bound here so modules.enabled.json is read & validated
        // BEFORE their providers run.
        $this->app->singleton(ModuleRuntime::class, function ($app): ModuleRuntime {
            $base = base_path();
            $strict = (bool) ($_ENV['MODULE_STRICT'] ?? env('MODULE_STRICT', true));

            return new ModuleRuntime(
                app: $app,
                modulesRoot: dirname($base).'/modules',
                enabledManifestPath: $base.'/modules.enabled.json',
                strict: $strict,
            );
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');

        // Discover, validate, sort, and register module providers.
        $this->app->make(ModuleRuntime::class)->boot();
    }
}
