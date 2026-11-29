<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Http\Requests\CatalogAdminRequest;
use App\Http\Resources\Store\StoreResource;
use App\Services\Store\ListAdminStoresService;
use Illuminate\Http\JsonResponse;

final class ListStoresController
{
    public function __construct(private readonly ListAdminStoresService $service) {}

    public function __invoke(CatalogAdminRequest $request): JsonResponse
    {
        $stores = $this->service->execute($request->actor());

        return StoreResource::collection($stores)->additional(['total' => count($stores)])->response();
    }
}
