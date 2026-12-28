<?php

use App\Modules\Booking\Presentation\AdminBookingController;
use App\Modules\Booking\Presentation\ClientBookingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me/bookings', [ClientBookingController::class, 'index']);
    Route::post('bookings', [ClientBookingController::class, 'store'])->middleware('throttle:booking');

    Route::prefix('bookings/{id}')->whereNumber('id')->group(function () {
        Route::get('/', [ClientBookingController::class, 'show']);
        Route::post('cancel', [ClientBookingController::class, 'cancel']);
        Route::post('reschedule', [ClientBookingController::class, 'reschedule']);
    });

    Route::prefix('admin/bookings')->middleware('role:agent')->group(function () {
        Route::get('/', [AdminBookingController::class, 'index']);
        Route::post('/', [AdminBookingController::class, 'store']);

        Route::prefix('{id}')->whereNumber('id')->group(function () {
            Route::get('/', [AdminBookingController::class, 'show']);
            Route::post('confirm', [AdminBookingController::class, 'confirm']);
            Route::post('reject', [AdminBookingController::class, 'reject']);
            Route::post('cancel', [AdminBookingController::class, 'cancel']);
            Route::post('reschedule', [AdminBookingController::class, 'reschedule']);
            Route::post('complete', [AdminBookingController::class, 'complete']);
            Route::post('no-show', [AdminBookingController::class, 'noShow']);
        });
    });
});
