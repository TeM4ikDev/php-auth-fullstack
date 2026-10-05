<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AssignAttributeController;
use App\Http\Controllers\Admin\CreateAttributeController;
use App\Http\Controllers\Admin\CreateCategoryController;
use App\Http\Controllers\Admin\CreateProductController;
use App\Http\Controllers\Admin\CreateStoreController;
use App\Http\Controllers\Admin\DeleteAttributeController;
use App\Http\Controllers\Admin\DeleteCategoryController;
use App\Http\Controllers\Admin\DeleteProductController;
use App\Http\Controllers\Admin\DeleteProductImageController;
use App\Http\Controllers\Admin\DeleteStoreController;
use App\Http\Controllers\Admin\GetStockController;
use App\Http\Controllers\Admin\ListAttributesController;
use App\Http\Controllers\Admin\ListCategoriesController;
use App\Http\Controllers\Admin\ListCategoryAttributesController;
use App\Http\Controllers\Admin\ListProductsController as AdminListProductsController;
use App\Http\Controllers\Admin\ListStoresController as AdminListStoresController;
use App\Http\Controllers\Admin\SetStockController;
use App\Http\Controllers\Admin\UpdateAttributeController;
use App\Http\Controllers\Admin\UpdateCategoryController;
use App\Http\Controllers\Admin\UpdateProductController;
use App\Http\Controllers\Admin\UpdateStoreController;
use App\Http\Controllers\Admin\UploadProductImageController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Public\GetCategoriesController;
use App\Http\Controllers\Public\GetProductController;
use App\Http\Controllers\Public\ListProductsController;
use App\Http\Controllers\Public\ListStoresController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/health', HealthController::class);

// --- Публичные ---
Route::get('/catalog/stores', ListStoresController::class);
Route::get('/catalog/categories', GetCategoriesController::class);
Route::get('/catalog/products', ListProductsController::class);
Route::get('/catalog/products/{idOrSlug}', GetProductController::class);

// --- Админские ---
Route::middleware(['auth.jwt', 'catalog.admin'])->prefix('catalog/admin')->group(function (): void {
    Route::get('/stores', AdminListStoresController::class);
    Route::post('/stores', CreateStoreController::class);
    Route::patch('/stores/{id}', UpdateStoreController::class);
    Route::delete('/stores/{id}', DeleteStoreController::class);

    Route::middleware('catalog.store')->group(function (): void {
        Route::get('/categories', ListCategoriesController::class);
        Route::post('/categories', CreateCategoryController::class);
        Route::patch('/categories/{id}', UpdateCategoryController::class);
        Route::delete('/categories/{id}', DeleteCategoryController::class);

        Route::get('/attributes', ListAttributesController::class);
        Route::post('/attributes', CreateAttributeController::class);
        Route::patch('/attributes/{id}', UpdateAttributeController::class);
        Route::delete('/attributes/{id}', DeleteAttributeController::class);
        Route::get('/categories/{id}/attributes', ListCategoryAttributesController::class);
        Route::post('/categories/{id}/attributes', AssignAttributeController::class);

        Route::get('/products', AdminListProductsController::class);
        Route::post('/products', CreateProductController::class);
        Route::patch('/products/{id}', UpdateProductController::class);
        Route::delete('/products/{id}', DeleteProductController::class);

        Route::get('/products/{id}/stock', GetStockController::class);
        Route::put('/products/{id}/stock', SetStockController::class);

        Route::post('/products/{id}/images', UploadProductImageController::class);
        Route::delete('/products/{id}/images/{imageId}', DeleteProductImageController::class);
    });
});
