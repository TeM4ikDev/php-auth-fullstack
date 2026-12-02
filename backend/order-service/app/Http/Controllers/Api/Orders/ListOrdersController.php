<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Orders;

use App\Http\Requests\Order\ListOrdersRequest;
use App\Http\Resources\Order\OrderResource;
use App\Services\Order\ListOrdersService;
use Illuminate\Http\JsonResponse;

final class ListOrdersController
{
    public function __construct(private readonly ListOrdersService $listOrders) {}

    public function __invoke(ListOrdersRequest $request): JsonResponse
    {
        $result = $this->listOrders->execute($request->actor(), $request->toDto());

        return OrderResource::collection($result->items)->additional(['total' => $result->total])->response();
    }
}
