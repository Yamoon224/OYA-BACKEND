<?php

use App\Modules\Catalog\Presentation\CatalogAdminController;
use App\Modules\Catalog\Presentation\CatalogController;
use App\Modules\Catalog\Presentation\FavoriteController;
use Illuminate\Support\Facades\Route;

Route::get('filters', [CatalogController::class, 'filters']);
Route::get('resources', [CatalogController::class, 'index']);
Route::get('resources/{id}', [CatalogController::class, 'show'])->whereUuid('id');
Route::get('resources/{id}/views/{view}', [CatalogController::class, 'view'])->whereUuid(['id', 'view']);

Route::middleware('auth:sanctum')->prefix('me/favorites')->group(function () {
    Route::get('/', [FavoriteController::class, 'index']);
    Route::put('{id}', [FavoriteController::class, 'store'])->whereUuid('id');
    Route::delete('{id}', [FavoriteController::class, 'destroy'])->whereUuid('id');
});

// Agents need these lists to enter and filter bookings; changes are reserved to managers.
Route::middleware(['auth:sanctum', 'role:agent'])->prefix('admin')->group(function () {
    Route::get('establishments', [CatalogAdminController::class, 'establishments']);
    Route::get('resources', [CatalogAdminController::class, 'resources']);
    Route::get('resources/{id}', [CatalogAdminController::class, 'resource'])->whereUuid('id');

    Route::middleware('role:manager')->group(function () {
        Route::post('establishments', [CatalogAdminController::class, 'storeEstablishment']);
        Route::put('establishments/{id}', [CatalogAdminController::class, 'updateEstablishment'])->whereUuid('id');
        Route::post('resources', [CatalogAdminController::class, 'storeResource']);
        Route::put('resources/{id}', [CatalogAdminController::class, 'updateResource'])->whereUuid('id');
        Route::post('resources/{id}/photos', [CatalogAdminController::class, 'addPhoto'])->whereUuid('id');
        Route::delete('resources/{id}/photos/{photo}', [CatalogAdminController::class, 'deletePhoto'])->whereUuid(['id', 'photo']);
        Route::post('resources/{id}/views', [CatalogAdminController::class, 'addView'])->whereUuid('id');
        Route::delete('resources/{id}/views/{view}', [CatalogAdminController::class, 'deleteView'])->whereUuid(['id', 'view']);
    });
});
