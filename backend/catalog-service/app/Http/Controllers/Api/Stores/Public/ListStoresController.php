<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores\Public;

use App\Enums\StoreStatus;
use App\Http\Resources\Store\StoreResource;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class ListStoresController
{
    public function __construct(private readonly StoreRepositoryInterface $stores)
    {
    }

    public function __invoke(): JsonResponse
    {
        $stores = $this->stores->getList(status: StoreStatus::Active->value);

        return StoreResource::collection($stores)->additional(['total' => count($stores)])->response();
    }
}
