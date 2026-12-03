<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Reports\OrderReportController;
use App\Http\Controllers\Api\Reports\ProductReportController;
use App\Http\Controllers\Api\Reports\SearchReportController;
use App\Http\Controllers\Api\Reports\UserReportController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/analytics/health', HealthController::class);

Route::middleware(['auth.jwt', 'auth.reports'])->group(function (): void {
    Route::get('/analytics/users', UserReportController::class);
    Route::get('/analytics/orders', OrderReportController::class);
    Route::get('/analytics/search', SearchReportController::class);
    Route::get('/analytics/products', ProductReportController::class);
});
