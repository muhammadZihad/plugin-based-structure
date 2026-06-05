<?php

declare(strict_types=1);

namespace Acme\PaymentStripe;

use Acme\Engine\Registries\PaymentGatewayRegistry;
use Acme\PaymentStripe\Gateways\StripeGateway;
use Illuminate\Support\ServiceProvider;

final class PaymentStripeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register the gateway INTO the engine's registry. The engine
        // never imports anything from this module — only its contract.
        $this->app->make(PaymentGatewayRegistry::class)
            ->register('stripe', StripeGateway::class);

        $this->mergeConfigFrom(__DIR__.'/../config/payment-stripe.php', 'payment-stripe');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
