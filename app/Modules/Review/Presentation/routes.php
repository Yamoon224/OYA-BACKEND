<?php

use App\Modules\Review\Presentation\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('resources/{id}/reviews', [ReviewController::class, 'index'])->whereUuid('id');

Route::middleware('auth:sanctum')->prefix('me/reviews')->group(function () {
    Route::get('{id}', [ReviewController::class, 'mine'])->whereUuid('id');
    Route::put('{id}', [ReviewController::class, 'store'])->whereUuid('id');
    Route::delete('{id}', [ReviewController::class, 'destroy'])->whereUuid('id');
});
