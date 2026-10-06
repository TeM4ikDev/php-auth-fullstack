<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\ListProductsRequest;
use App\Http\Resources\Product\ProductResource;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class ListProductsController
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function __invoke(ListProductsRequest $request): JsonResponse
    {
        $result = $this->products->getList($request->toFilter((int) $request->attributes->get('storeId')));

        return ProductResource::collection($result->items)->additional(['total' => $result->total])->response();
    }
}
