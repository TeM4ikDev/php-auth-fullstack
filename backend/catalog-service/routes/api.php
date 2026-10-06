<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/health', HealthController::class);

require __DIR__.'/api/stores.php';
require __DIR__.'/api/categories.php';
require __DIR__.'/api/attributes.php';
require __DIR__.'/api/products.php';
