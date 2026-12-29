<?php

use App\Modules\Availability\Presentation\AvailabilityController;
use App\Modules\Availability\Presentation\PlanningController;
use App\Modules\Availability\Presentation\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('resources/{id}/availability', AvailabilityController::class)->whereUuid('id');
Route::get('search', SearchController::class);

Route::middleware(['auth:sanctum', 'role:manager'])->prefix('admin')->group(function () {
    Route::get('resources/{id}/schedule', [PlanningController::class, 'schedule'])->whereUuid('id');
    Route::put('resources/{id}/schedule', [PlanningController::class, 'updateSchedule'])->whereUuid('id');
    Route::get('closures', [PlanningController::class, 'closures']);
    Route::post('closures', [PlanningController::class, 'storeClosure']);
    Route::delete('closures/{id}', [PlanningController::class, 'destroyClosure'])->whereUuid('id');
});
