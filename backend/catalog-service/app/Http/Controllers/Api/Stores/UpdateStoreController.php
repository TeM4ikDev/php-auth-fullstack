<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Auth\CatalogActor;
use App\Http\Requests\Store\UpdateStoreRequest;
use App\Http\Resources\Store\StoreResource;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class UpdateStoreController
{
    public function __construct(private readonly StoreRepositoryInterface $stores)
    {
    }

    public function __invoke(UpdateStoreRequest $request, int $id): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        if (!$actor->canAccessStore($id)) {
            abort(403, 'Insufficient permissions.');
        }

        $store = $this->stores->update($id, $request->toDto());

        return (new StoreResource($store))->response();
    }
}
