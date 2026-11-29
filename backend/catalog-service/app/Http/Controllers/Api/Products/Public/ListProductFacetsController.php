<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products\Public;

use App\Http\Requests\Product\PublicListProductFacetsRequest;
use App\Http\Resources\Product\ProductFacetResource;
use App\Services\Product\ListProductFacetsService;
use Illuminate\Http\JsonResponse;

final class ListProductFacetsController
{
    public function __construct(private readonly ListProductFacetsService $service) {}

    public function __invoke(PublicListProductFacetsRequest $request): JsonResponse
    {
        return ProductFacetResource::collection($this->service->execute($request->toDto()))->response();
    }
}
