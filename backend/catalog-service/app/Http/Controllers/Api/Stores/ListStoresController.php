<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Auth\CatalogActor;
use App\Http\Resources\Store\StoreResource;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListStoresController
{
    public function __construct(private readonly StoreRepositoryInterface $stores)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        $stores = $this->stores->getList(ids: $actor->isSuperadmin ? null : $actor->storeIds);

        return StoreResource::collection($stores)->additional(['total' => count($stores)])->response();
    }
}
