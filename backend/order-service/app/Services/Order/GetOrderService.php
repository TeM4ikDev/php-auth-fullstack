<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\OrderRequestDto;
use App\Dto\Order\OrderResponseDto;
use App\Exceptions\OrderNotFoundException;
use App\Repositories\Interfaces\OrderRepositoryInterface;

final class GetOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OrderAccessPolicy $policy,
    ) {}

    public function execute(OrderRequestDto $data): OrderResponseDto
    {
        $order = $this->orders->getById($data->orderId) ?? throw new OrderNotFoundException;

        $this->policy->assertCanView($data->actor, $order);

        return $this->policy->present($data->actor, $order);
    }
}
