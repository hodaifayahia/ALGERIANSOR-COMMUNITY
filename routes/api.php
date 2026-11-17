<?php

use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Middleware\EnsureApiAccountIsActive;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Minimal mobile API (Phase 9 contract §8.3, ADR P9-G/H)
|--------------------------------------------------------------------------
|
| Sanctum bearer tokens (ability `mobile`), the signed-in member, devices for future push messages and the database
| notifications. Every authenticated route runs the panel access rule (EnsureApiAccountIsActive), resolves the
| institution view and is throttled per member. Errors render as JSON (bootstrap/app.php).
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('tokens', [TokenController::class, 'store'])
        ->middleware('throttle:api-tokens')
        ->name('tokens.store');

    Route::middleware(['auth:sanctum', EnsureApiAccountIsActive::class, 'institution', 'throttle:api'])->group(function (): void {
        Route::delete('tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

        Route::get('me', MeController::class)->name('me');

        Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::delete('devices/{device:uuid}', [DeviceController::class, 'destroy'])
            ->missing(fn () => abort(404))
            ->name('devices.destroy');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])
            ->whereUuid('id')
            ->name('notifications.read');
    });
});
