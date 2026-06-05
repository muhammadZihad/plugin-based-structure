<?php

declare(strict_types=1);

use Acme\AuthGoogle\Http\Controllers\GoogleOAuthController;
use Illuminate\Support\Facades\Route;

Route::get('api/modules/google/redirect', [GoogleOAuthController::class, 'redirect']);
Route::get('api/modules/google/callback', [GoogleOAuthController::class, 'callback']);
