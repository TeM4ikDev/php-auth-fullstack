<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\ListStores;
use App\Domain\Auth\CatalogActor;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\StoreResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListStoresController
{
    public function __construct(private readonly ListStores $listStores)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        $stores = $this->listStores->handle(ids: $actor->isSuperadmin ? null : $actor->storeIds);

        return response()->json(CollectionResource::wrap(
            array_map(StoreResource::fromDto(...), $stores),
            count($stores),
        ));
    }
}
