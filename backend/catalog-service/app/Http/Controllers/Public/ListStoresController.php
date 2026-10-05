<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Application\Service\ListStores;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\StoreResource;
use Illuminate\Http\JsonResponse;

final class ListStoresController
{
    public function __construct(private readonly ListStores $listStores)
    {
    }

    public function __invoke(): JsonResponse
    {
        $stores = $this->listStores->handle(status: 'active');

        return response()->json(CollectionResource::wrap(
            array_map(StoreResource::fromDto(...), $stores),
            count($stores),
        ));
    }
}
