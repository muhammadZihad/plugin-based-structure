<?php

declare(strict_types=1);

use Acme\PaymentStripe\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('api/modules/stripe/webhook', [StripeWebhookController::class, 'handle']);

Route::get('api/modules/stripe/config', function () {
    return response()->json([
        'publishable_key' => env('STRIPE_PUBLISHABLE'),
    ]);
});
