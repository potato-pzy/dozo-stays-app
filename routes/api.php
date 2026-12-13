<?php

use App\Http\Controllers\Api\V1\WebsiteController;
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/payment/{gateway}', PaymentWebhookController::class)
    ->where('gateway', '.+')
    ->name('webhooks.payment');

// Read-only marketing-website feed (ADR-011). max_age=0 + ETag: browsers
// revalidate every request and get a cheap 304 until something changes.
Route::prefix('v1/website')
    ->name('api.v1.website.')
    ->middleware(['throttle:120,1', 'cache.headers:public;max_age=0;etag'])
    ->group(function () {
        Route::get('site', [WebsiteController::class, 'site'])->name('site');
        Route::get('listings', [WebsiteController::class, 'listings'])->name('listings');
        Route::get('listings/{property:public_slug}', [WebsiteController::class, 'listing'])->name('listings.show');
    });
