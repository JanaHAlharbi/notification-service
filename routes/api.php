<?php

use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'time' => now()->toIso8601String()]));

Route::prefix('v1')->group(function () {
    Route::middleware('auth.source_system')->group(function () {
        Route::post('/events', [EventController::class, 'store']);
    });

    // Read APIs are not source-system-authenticated in this MVP (they'd
    // sit behind a separate internal/admin auth in a real system - out of
    // scope per Section 4).
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{event}', [EventController::class, 'show']);
    Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show']);
    Route::get('/users/{recipient}/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
});