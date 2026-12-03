<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Repositories\Interfaces\OrderRepositoryInterface;

final class RetryRefundsService
{
    private const BATCH_LIMIT = 50;

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly RefundOrderService $refund,
    ) {}

    public function execute(): int
    {
        $refunded = 0;

        foreach ($this->orders->getPendingRefundIds(self::BATCH_LIMIT) as $orderId) {
            $refunded += (int) $this->refund->execute($orderId);
        }

        return $refunded;
    }
}
