<?php

use App\Http\Controllers\Front\BookingApiController;
use App\Http\Controllers\Front\CommsWebhookController;
use App\Http\Controllers\Front\MpesaCallbackController;
use App\Http\Controllers\Front\WebhookController;
use Illuminate\Support\Facades\Route;

// Public, stateless: online booking and payment callbacks.
Route::prefix('public')->middleware('throttle:60,1')->group(function () {
    Route::get('services', [BookingApiController::class, 'services']);
    Route::get('staff', [BookingApiController::class, 'staff']);
    Route::get('slots', [BookingApiController::class, 'slots']);
    Route::post('bookings', [BookingApiController::class, 'store'])->middleware('throttle:10,1');
    Route::post('bookings/{ref}/deposit', [BookingApiController::class, 'deposit'])->middleware('throttle:10,1');
    Route::get('bookings/{ref}/status', [BookingApiController::class, 'status']);
});

// Payment providers call back without a browser session; each URL carries its own secret token.
Route::match(['get', 'post'], 'webhooks/payments/{code}/{token}', [WebhookController::class, 'handle']);

// Africa's Talking and WhatsApp (Meta). The token in the address is the secret; WhatsApp events are also signed.
Route::prefix('webhooks/comms')->group(function () {
    Route::post('africastalking/{token}/delivery', [CommsWebhookController::class, 'atDelivery']);
    Route::post('africastalking/{token}/incoming', [CommsWebhookController::class, 'atIncoming']);
    Route::post('africastalking/{token}/optout', [CommsWebhookController::class, 'atOptOut']);
    Route::get('whatsapp/{token}', [CommsWebhookController::class, 'waVerify']);
    Route::post('whatsapp/{token}', [CommsWebhookController::class, 'waEvents']);
});

// Safaricom callbacks live under a short neutral address: Safaricom refuses callback URLs that contain the word "mpesa".
Route::match(['get', 'post'], 'cb/{token}', [WebhookController::class, 'byToken']);
Route::post('cb/{token}/{kind}', [MpesaCallbackController::class, 'handle']);

// ZKTeco ADMS push endpoint. The per-device bearer token is part of the URL; use HTTPS only.
Route::post('attendance/zkteco/{token}', [\App\Http\Controllers\Admin\DeviceManagementController::class, 'admsPush'])->middleware('throttle:120,1');
