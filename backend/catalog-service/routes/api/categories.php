<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Categories\AssignAttributeController;
use App\Http\Controllers\Api\Categories\CreateCategoryController;
use App\Http\Controllers\Api\Categories\DeleteCategoryController;
use App\Http\Controllers\Api\Categories\ListCategoriesController;
use App\Http\Controllers\Api\Categories\ListCategoryAttributesController;
use App\Http\Controllers\Api\Categories\ListCategoryAttributeValuesController;
use App\Http\Controllers\Api\Categories\Public\ListCategoriesController as PublicListCategoriesController;
use App\Http\Controllers\Api\Categories\UpdateCategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/categories', PublicListCategoriesController::class);

Route::middleware(['auth.jwt', 'catalog.admin', 'catalog.store'])->prefix('catalog/admin')->group(function (): void {
    Route::get('/categories', ListCategoriesController::class);
    Route::post('/categories', CreateCategoryController::class);
    Route::patch('/categories/{id}', UpdateCategoryController::class);
    Route::delete('/categories/{id}', DeleteCategoryController::class);

    Route::get('/categories/{id}/attributes', ListCategoryAttributesController::class);
    Route::post('/categories/{id}/attributes', AssignAttributeController::class);
    Route::get('/categories/{id}/attribute-values', ListCategoryAttributeValuesController::class);
});
