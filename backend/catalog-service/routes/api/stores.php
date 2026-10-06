<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Stores\CreateStoreController;
use App\Http\Controllers\Api\Stores\DeleteStoreController;
use App\Http\Controllers\Api\Stores\ListStoresController;
use App\Http\Controllers\Api\Stores\Public\ListStoresController as PublicListStoresController;
use App\Http\Controllers\Api\Stores\UpdateStoreController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/stores', PublicListStoresController::class);

Route::middleware(['auth.jwt', 'catalog.admin'])->prefix('catalog/admin')->group(function (): void {
    Route::get('/stores', ListStoresController::class);
    Route::post('/stores', CreateStoreController::class);
    Route::patch('/stores/{id}', UpdateStoreController::class);
    Route::delete('/stores/{id}', DeleteStoreController::class);
});
