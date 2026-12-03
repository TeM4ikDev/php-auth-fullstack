<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Orders;

use App\Http\Requests\Order\AdvanceDeliveryRequest;
use App\Http\Resources\Order\OrderResource;
use App\Services\Delivery\ManualDeliveryService;
use Illuminate\Http\JsonResponse;

final class AdvanceDeliveryController
{
    public function __construct(private readonly ManualDeliveryService $delivery) {}

    public function __invoke(AdvanceDeliveryRequest $request, string $orderId): JsonResponse
    {
        return (new OrderResource($this->delivery->execute($request->toDto($orderId))))->response();
    }
}
