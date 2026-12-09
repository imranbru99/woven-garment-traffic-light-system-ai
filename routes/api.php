<?php

use App\Http\Controllers\Api\V1\HardwareDeviceController;
use App\Http\Controllers\Api\V1\InlineSyncController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Controllers\Api\V1\VisionWebhookController;
use App\Http\Controllers\TvBoardController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Supports both same-origin browser sessions (any factory LAN IP/port) and Sanctum Bearer tokens
    Route::middleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        'auth:web,sanctum',
        'factory.scope',
        'throttle:api',
    ])->group(function (): void {
        Route::get('/pwa/bootstrap', [LookupController::class, 'bootstrap'])->name('api.pwa.bootstrap');
        Route::get('/pwa/resolve-qr', [LookupController::class, 'resolveQr'])->name('api.pwa.resolve-qr');

        Route::post('/inline-inspections', [InlineSyncController::class, 'store'])->name('api.inline.store');
        Route::post('/inline-inspections/sync', [InlineSyncController::class, 'syncBatch'])->name('api.inline.sync');
        Route::post('/inline-inspections/{inspection}/photos', [InlineSyncController::class, 'uploadPhoto'])->name('api.inline.photos');

        Route::get('/live-board', [TvBoardController::class, 'snapshot'])->name('api.live-board.snapshot');

        // Reserved future API for camera-based defect detection pipelines
        Route::post('/vision/events', [VisionWebhookController::class, 'ingest'])->name('api.vision.ingest');
    });

    // Token-secured ESP32 Hardware Light Unit API
    Route::prefix('hardware')
        ->middleware(['hardware.auth', 'throttle:hardware'])
        ->group(function (): void {
            Route::post('/heartbeat', [HardwareDeviceController::class, 'heartbeat'])->name('api.hardware.heartbeat');
            Route::get('/state', [HardwareDeviceController::class, 'state'])->name('api.hardware.state');
        });
});
