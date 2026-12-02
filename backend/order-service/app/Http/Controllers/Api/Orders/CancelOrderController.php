<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Orders;

use App\Http\Requests\Order\OrderRequest;
use App\Http\Resources\Order\OrderResource;
use App\Services\Order\CancelOrderService;
use Illuminate\Http\JsonResponse;

final class CancelOrderController
{
    public function __construct(private readonly CancelOrderService $cancelOrder) {}

    public function __invoke(OrderRequest $request, string $orderId): JsonResponse
    {
        return (new OrderResource($this->cancelOrder->execute($request->toDto($orderId))))->response();
    }
}
