<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products\Public;

use App\Http\Requests\Product\PublicPriceHistoryRequest;
use App\Http\Resources\Product\PriceHistoryResource;
use App\Services\Product\GetPriceHistoryService;
use Illuminate\Http\JsonResponse;

final class GetPriceHistoryController
{
    public function __construct(private readonly GetPriceHistoryService $service) {}

    public function __invoke(PublicPriceHistoryRequest $request, string $idOrSlug): JsonResponse
    {
        return (new PriceHistoryResource($this->service->execute($request->toDto($idOrSlug))))->response();
    }
}
