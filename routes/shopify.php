<?php

use App\Http\Controllers\AppHomeController;
use App\Http\Controllers\ShopifyAuthController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Shopify routes are stateless: no session cookies (they do not work reliably in the admin iframe)
// and no CSRF tokens. Every request is authenticated by Shopify itself: session tokens for App
// Home, HMAC for webhooks.

Route::middleware(['shopify.app-home', 'shopify.plan'])->group(function () {
    Route::get('/', [AppHomeController::class, 'index']);
    Route::get('/api/summary', [AppHomeController::class, 'summary']);
});

Route::get('/auth/patch-id-token', [ShopifyAuthController::class, 'patchIdToken']);
Route::post('/webhooks', WebhookController::class);
