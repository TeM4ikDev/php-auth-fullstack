<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Orders;

use App\Http\Requests\Order\OrderRequest;
use App\Http\Resources\Order\OrderResource;
use App\Services\Order\GetOrderService;
use Illuminate\Http\JsonResponse;

final class GetOrderController
{
    public function __construct(private readonly GetOrderService $getOrder) {}

    public function __invoke(OrderRequest $request, string $orderId): JsonResponse
    {
        return (new OrderResource($this->getOrder->execute($request->toDto($orderId))))->response();
    }
}
