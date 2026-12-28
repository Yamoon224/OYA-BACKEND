<?php

use App\Modules\Notification\Presentation\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('me/devices', [NotificationController::class, 'registerDevice']);
    Route::delete('me/devices', [NotificationController::class, 'removeDevice']);
    Route::get('me/notification-preferences', [NotificationController::class, 'preferences']);
    Route::put('me/notification-preferences', [NotificationController::class, 'savePreferences']);

    Route::middleware('role:admin')->prefix('admin/notification-templates')->group(function () {
        Route::get('/', [NotificationController::class, 'templates']);
        Route::put('{key}', [NotificationController::class, 'saveTemplate']);
        Route::delete('{key}', [NotificationController::class, 'resetTemplate']);
    });
});
