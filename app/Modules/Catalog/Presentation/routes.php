<?php

use App\Modules\Catalog\Presentation\CatalogAdminController;
use App\Modules\Catalog\Presentation\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('filters', [CatalogController::class, 'filters']);
Route::get('resources', [CatalogController::class, 'index']);
Route::get('resources/{id}', [CatalogController::class, 'show'])->whereNumber('id');

// Agents need these lists to enter and filter bookings; changes are reserved to managers.
Route::middleware(['auth:sanctum', 'role:agent'])->prefix('admin')->group(function () {
    Route::get('establishments', [CatalogAdminController::class, 'establishments']);
    Route::get('resources', [CatalogAdminController::class, 'resources']);
    Route::get('resources/{id}', [CatalogAdminController::class, 'resource'])->whereNumber('id');

    Route::middleware('role:manager')->group(function () {
        Route::post('establishments', [CatalogAdminController::class, 'storeEstablishment']);
        Route::put('establishments/{id}', [CatalogAdminController::class, 'updateEstablishment'])->whereNumber('id');
        Route::post('resources', [CatalogAdminController::class, 'storeResource']);
        Route::put('resources/{id}', [CatalogAdminController::class, 'updateResource'])->whereNumber('id');
        Route::post('resources/{id}/photos', [CatalogAdminController::class, 'addPhoto'])->whereNumber('id');
        Route::delete('resources/{id}/photos/{photo}', [CatalogAdminController::class, 'deletePhoto'])->whereNumber(['id', 'photo']);
    });
});
