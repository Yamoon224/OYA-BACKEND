<?php

use App\Modules\Transport\Presentation\AdminFareController;
use App\Modules\Transport\Presentation\AdminRideController;
use App\Modules\Transport\Presentation\AdminTaxiController;
use App\Modules\Transport\Presentation\DriverController;
use App\Modules\Transport\Presentation\PassengerController;
use Illuminate\Support\Facades\Route;

Route::prefix('transport')->group(function () {
    Route::get('taxis', [PassengerController::class, 'nearby']);
    Route::get('fares', [PassengerController::class, 'fares']);
    Route::post('rides', [PassengerController::class, 'store'])->middleware('throttle:ride');
    Route::get('rides/{id}', [PassengerController::class, 'show'])->whereUuid('id');
    Route::post('rides/{id}/cancel', [PassengerController::class, 'cancel'])->whereUuid('id');

    // The driver: the secret of their link stands for the session.
    Route::prefix('drivers/{id}')->whereUuid('id')->group(function () {
        Route::get('/', [DriverController::class, 'show']);
        Route::patch('/', [DriverController::class, 'update']);
        Route::post('rides/{ride}', [DriverController::class, 'answer'])->whereUuid('ride');
    });
});

Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('rides', [AdminRideController::class, 'index'])->middleware('role:agent');

    Route::middleware('role:manager')->group(function () {
        Route::get('taxis', [AdminTaxiController::class, 'index']);
        Route::post('taxis', [AdminTaxiController::class, 'store']);
        Route::patch('taxis/{id}', [AdminTaxiController::class, 'update'])->whereUuid('id');
        Route::delete('taxis/{id}', [AdminTaxiController::class, 'destroy'])->whereUuid('id');
        Route::post('taxis/{id}/link', [AdminTaxiController::class, 'renewLink'])->whereUuid('id');

        Route::get('transfer-fares', [AdminFareController::class, 'index']);
        Route::post('transfer-fares', [AdminFareController::class, 'store']);
        Route::patch('transfer-fares/{id}', [AdminFareController::class, 'update'])->whereUuid('id');
        Route::delete('transfer-fares/{id}', [AdminFareController::class, 'destroy'])->whereUuid('id');
    });
});
