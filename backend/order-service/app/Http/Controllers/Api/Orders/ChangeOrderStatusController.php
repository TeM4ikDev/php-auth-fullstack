<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Orders;

use App\Http\Requests\Order\ChangeOrderStatusRequest;
use App\Http\Resources\Order\OrderResource;
use App\Services\Order\ChangeOrderStatusService;
use Illuminate\Http\JsonResponse;

final class ChangeOrderStatusController
{
    public function __construct(private readonly ChangeOrderStatusService $changeStatus) {}

    public function __invoke(ChangeOrderStatusRequest $request, string $orderId): JsonResponse
    {
        return (new OrderResource($this->changeStatus->execute($request->toDto($orderId))))->response();
    }
}
