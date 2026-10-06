<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Attributes\CreateAttributeController;
use App\Http\Controllers\Api\Attributes\DeleteAttributeController;
use App\Http\Controllers\Api\Attributes\ListAttributesController;
use App\Http\Controllers\Api\Attributes\UpdateAttributeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.jwt', 'catalog.admin', 'catalog.store'])->prefix('catalog/admin')->group(function (): void {
    Route::get('/attributes', ListAttributesController::class);
    Route::post('/attributes', CreateAttributeController::class);
    Route::patch('/attributes/{id}', UpdateAttributeController::class);
    Route::delete('/attributes/{id}', DeleteAttributeController::class);
});
