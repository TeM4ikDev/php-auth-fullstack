<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\ListProducts;
use App\Http\Requests\Admin\ListProductsRequest;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;

final class ListProductsController
{
    public function __construct(private readonly ListProducts $listProducts)
    {
    }

    public function __invoke(ListProductsRequest $request): JsonResponse
    {
        $result = $this->listProducts->handle($request->toFilter((int) $request->attributes->get('storeId')));

        return response()->json(CollectionResource::wrap(
            array_map(ProductResource::fromDto(...), $result->items),
            $result->total,
        ));
    }
}
