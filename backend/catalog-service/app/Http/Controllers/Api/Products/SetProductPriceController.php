<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\SetPriceRequest;
use App\Http\Resources\Product\ProductResource;
use App\Services\Product\SetProductPriceService;
use Illuminate\Http\JsonResponse;

final class SetProductPriceController
{
    public function __construct(private readonly SetProductPriceService $service) {}

    public function __invoke(SetPriceRequest $request): JsonResponse
    {
        return (new ProductResource($this->service->execute($request->toDto())))->response();
    }
}
