<?php

declare(strict_types=1);

namespace Acme\CheckoutConfirm;

use Illuminate\Support\ServiceProvider;

/**
 * This module's value lives entirely in its frontend package (@acme/checkout-confirm).
 * The backend provider exists so the engine's ModuleRuntime can discover it,
 * validate its engine compatibility range, and confirm the {backend, frontend}
 * versions stay in lockstep — same as any other module.
 */
final class CheckoutConfirmServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}
