<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Http\Requests\Store\CreateStoreRequest;
use App\Http\Resources\Store\StoreResource;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class CreateStoreController
{
    public function __construct(private readonly StoreRepositoryInterface $stores)
    {
    }

    public function __invoke(CreateStoreRequest $request): JsonResponse
    {
        $store = $this->stores->create($request->toDto());

        return (new StoreResource($store))->response()->setStatusCode(201);
    }
}
