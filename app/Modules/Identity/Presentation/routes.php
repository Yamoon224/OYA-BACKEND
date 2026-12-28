<?php

use App\Modules\Identity\Presentation\AuthController;
use App\Modules\Identity\Presentation\ProfileController;
use App\Modules\Identity\Presentation\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
});

Route::get('auth/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->whereNumber('id')->middleware(['signed', 'throttle:api'])->name('verification.verify');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [ProfileController::class, 'show']);
    Route::patch('me', [ProfileController::class, 'update']);
    Route::get('me/export', [ProfileController::class, 'export']);

    Route::middleware('throttle:auth')->group(function () {
        Route::put('me/password', [ProfileController::class, 'password']);
        Route::delete('me', [ProfileController::class, 'destroy']);
        Route::post('auth/email/resend', [ProfileController::class, 'resendVerification']);
        Route::post('auth/two-factor/setup', [ProfileController::class, 'setupTwoFactor']);
        Route::post('auth/two-factor/confirm', [ProfileController::class, 'confirmTwoFactor']);
    });

    Route::middleware('role:admin')->prefix('admin/users')->group(function () {
        Route::get('/', [StaffController::class, 'index']);
        Route::post('/', [StaffController::class, 'store']);
        Route::patch('{id}', [StaffController::class, 'update'])->whereNumber('id');
    });
});
