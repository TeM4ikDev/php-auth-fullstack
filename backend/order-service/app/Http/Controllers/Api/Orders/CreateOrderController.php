<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Orders;

use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Resources\Order\OrderResource;
use App\Services\Order\CreateOrderService;
use Illuminate\Http\JsonResponse;

final class CreateOrderController
{
    public function __construct(private readonly CreateOrderService $createOrder) {}

    public function __invoke(CreateOrderRequest $request): JsonResponse
    {
        return (new OrderResource($this->createOrder->execute($request->toDto())))->response()->setStatusCode(201);
    }
}
