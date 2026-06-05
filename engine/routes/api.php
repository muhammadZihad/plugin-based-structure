<?php

declare(strict_types=1);

use Acme\Engine\Http\Controllers\Api\AuthController;
use Acme\Engine\Http\Controllers\Api\CartController;
use Acme\Engine\Http\Controllers\Api\CheckoutController;
use Acme\Engine\Http\Controllers\Api\OrderController;
use Acme\Engine\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function (): void {
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{id}', [ProductController::class, 'show']);

    Route::get('cart', [CartController::class, 'show']);
    Route::post('cart/items', [CartController::class, 'addItem']);
    Route::delete('cart/items/{itemId}', [CartController::class, 'removeItem']);

    Route::get('checkout/payment-methods', [CheckoutController::class, 'paymentMethods']);
    Route::post('checkout', [CheckoutController::class, 'checkout']);

    Route::get('orders/{id}', [OrderController::class, 'show']);

    Route::get('auth/methods', [AuthController::class, 'methods']);
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});
