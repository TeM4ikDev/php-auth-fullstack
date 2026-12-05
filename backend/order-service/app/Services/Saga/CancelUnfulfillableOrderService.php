<?php

declare(strict_types=1);

namespace App\Services\Saga;

use App\Dto\Order\CloseOrderDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Order\CloseOrderService;
use Psr\Log\LoggerInterface;

final class CancelUnfulfillableOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CloseOrderService $closeOrder,
        private readonly LoggerInterface $logger,
    ) {}

    public function execute(string $orderId): void
    {
        $this->transactionManager->transaction(function () use ($orderId): void {
            $order = $this->orders->lockById($orderId);

            if ($order === null) {
                return;
            }

            if (! $order->status->isPaid()) {
                $this->logger->error('A paid order has no stock but can no longer be cancelled automatically.', [
                    'orderId' => $orderId,
                    'status' => $order->status->value,
                ]);

                return;
            }

            $this->closeOrder->execute(new CloseOrderDto($order, OrderStatus::Cancelled, CloseReason::InsufficientStock));
        });
    }
}
