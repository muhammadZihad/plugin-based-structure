<?php

declare(strict_types=1);

namespace Acme\ShippingAddress;

use Illuminate\Support\ServiceProvider;

/**
 * Frontend-only module. The backend provider exists so ModuleRuntime can
 * discover the module, validate its engine compatibility range, and keep
 * the {backend, frontend} versions in lockstep.
 */
final class ShippingAddressServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}
