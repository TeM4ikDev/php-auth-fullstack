<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Http\Requests\Store\UpdateStoreRequest;
use App\Http\Resources\Store\StoreResource;
use App\Services\Store\UpdateStoreService;
use Illuminate\Http\JsonResponse;

final class UpdateStoreController
{
    public function __construct(private readonly UpdateStoreService $service) {}

    public function __invoke(UpdateStoreRequest $request, int $id): JsonResponse
    {
        $store = $this->service->execute($request->attributes->get('catalogActor'), $id, $request->toDto());

        return (new StoreResource($store))->response();
    }
}
