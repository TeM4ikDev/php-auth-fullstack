<?php

declare(strict_types=1);

namespace App\Services\Saga;

use App\Enums\OrderStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Config\OrderConfig;
use DateTimeImmutable;

final class MarkStockReservedService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OrderConfig $config,
    ) {}

    public function execute(string $orderId, DateTimeImmutable $reservationExpiresAt): void
    {
        $this->transactionManager->transaction(function () use ($orderId, $reservationExpiresAt): void {
            $order = $this->orders->lockById($orderId);

            if ($order === null || $order->status !== OrderStatus::Created) {
                return;
            }

            $this->orders->markStockReserved(
                $orderId,
                $reservationExpiresAt->modify("-{$this->config->paymentMarginSeconds} seconds"),
            );
        });
    }
}
