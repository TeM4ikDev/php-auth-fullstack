<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Products\CreateProductController;
use App\Http\Controllers\Api\Products\DeleteProductController;
use App\Http\Controllers\Api\Products\DeletePricePointController;
use App\Http\Controllers\Api\Products\DeleteProductImageController;
use App\Http\Controllers\Api\Products\EditPricePointController;
use App\Http\Controllers\Api\Products\GetPriceHistoryController as AdminGetPriceHistoryController;
use App\Http\Controllers\Api\Products\GetProductController as AdminGetProductController;
use App\Http\Controllers\Api\Products\GetStockController;
use App\Http\Controllers\Api\Products\ListProductImagesController;
use App\Http\Controllers\Api\Products\ListProductsController;
use App\Http\Controllers\Api\Products\Public\GetPriceHistoryController;
use App\Http\Controllers\Api\Products\Public\GetProductController;
use App\Http\Controllers\Api\Products\Public\ListProductFacetsController;
use App\Http\Controllers\Api\Products\Public\ListProductsController as PublicListProductsController;
use App\Http\Controllers\Api\Products\SetProductPriceController;
use App\Http\Controllers\Api\Products\SetStockController;
use App\Http\Controllers\Api\Products\UpdateProductController;
use App\Http\Controllers\Api\Products\UploadProductImageController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/filters', ListProductFacetsController::class);
Route::get('/catalog/products', PublicListProductsController::class);
Route::get('/catalog/products/{idOrSlug}', GetProductController::class);
Route::get('/catalog/products/{idOrSlug}/price-history', GetPriceHistoryController::class);

Route::middleware(['auth.jwt', 'catalog.admin', 'catalog.store'])->prefix('catalog/admin')->group(function (): void {
    Route::get('/products', ListProductsController::class);
    Route::post('/products', CreateProductController::class);
    Route::get('/products/{id}', AdminGetProductController::class);
    Route::patch('/products/{id}', UpdateProductController::class);
    Route::delete('/products/{id}', DeleteProductController::class);

    Route::get('/products/{id}/price-history', AdminGetPriceHistoryController::class);
    Route::put('/products/{id}/price', SetProductPriceController::class);
    Route::patch('/products/{id}/price-history/{pointId}', EditPricePointController::class);
    Route::delete('/products/{id}/price-history/{pointId}', DeletePricePointController::class);

    Route::get('/products/{id}/stock', GetStockController::class);
    Route::put('/products/{id}/stock', SetStockController::class);

    Route::get('/products/{id}/images', ListProductImagesController::class);
    Route::post('/products/{id}/images', UploadProductImageController::class);
    Route::delete('/products/{id}/images/{imageId}', DeleteProductImageController::class);
});
