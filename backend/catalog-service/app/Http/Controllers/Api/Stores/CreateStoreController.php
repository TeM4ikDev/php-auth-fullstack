<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Http\Requests\Store\CreateStoreRequest;
use App\Http\Resources\Store\StoreResource;
use App\Services\Store\CreateStoreService;
use Illuminate\Http\JsonResponse;

final class CreateStoreController
{
    public function __construct(private readonly CreateStoreService $service) {}

    public function __invoke(CreateStoreRequest $request): JsonResponse
    {
        $store = $this->service->execute($request->actor(), $request->toDto());

        return (new StoreResource($store))->response()->setStatusCode(201);
    }
}
