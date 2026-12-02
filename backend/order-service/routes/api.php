<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Orders\CancelOrderController;
use App\Http\Controllers\Api\Orders\ChangeOrderStatusController;
use App\Http\Controllers\Api\Orders\CreateOrderController;
use App\Http\Controllers\Api\Orders\GetOrderController;
use App\Http\Controllers\Api\Orders\ListOrdersController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/orders/health', HealthController::class);

Route::middleware('auth.jwt')->group(function (): void {
    Route::post('/orders', CreateOrderController::class);
    Route::get('/orders', ListOrdersController::class);
    Route::get('/orders/{orderId}', GetOrderController::class)->whereUuid('orderId');
    Route::post('/orders/{orderId}/cancel', CancelOrderController::class)->whereUuid('orderId');
    Route::patch('/orders/{orderId}/status', ChangeOrderStatusController::class)->whereUuid('orderId');
});
