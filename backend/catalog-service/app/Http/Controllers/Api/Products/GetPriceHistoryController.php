<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\AdminPriceHistoryRequest;
use App\Http\Resources\Product\PriceHistoryResource;
use App\Services\Product\GetAdminPriceHistoryService;
use Illuminate\Http\JsonResponse;

final class GetPriceHistoryController
{
    public function __construct(private readonly GetAdminPriceHistoryService $service) {}

    public function __invoke(AdminPriceHistoryRequest $request): JsonResponse
    {
        return (new PriceHistoryResource($this->service->execute($request->toDto())))->response();
    }
}
