<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\CloseOrderDto;
use App\Dto\Order\OrderResponseDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Config\OrderConfig;
use App\Services\Payment\AbandonPaymentService;
use DateTimeImmutable;

final class ExpireOrdersService
{
    private const BATCH_LIMIT = 100;

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CloseOrderService $closeOrder,
        private readonly AbandonPaymentService $abandonPayment,
        private readonly OrderConfig $config,
    ) {}

    public function execute(): int
    {
        return $this->expireUnpaid() + $this->expireUnanswered();
    }

    private function expireUnpaid(): int
    {
        $expired = 0;

        foreach ($this->orders->getOverduePaymentIds(self::BATCH_LIMIT) as $orderId) {
            $order = $this->transactionManager->transaction(function () use ($orderId): ?OrderResponseDto {
                $order = $this->orders->lockById($orderId);

                if ($order === null || ! $order->status->isAwaitingPayment() || ! $order->isPaymentOverdue(new DateTimeImmutable)) {
                    return null;
                }

                $this->closeOrder->execute(new CloseOrderDto($order, OrderStatus::PaymentFailed, CloseReason::PaymentExpired));

                return $order;
            });

            if ($order !== null) {
                $this->abandonPayment->execute($order->paymentIntentId);
                $expired++;
            }
        }

        return $expired;
    }

    private function expireUnanswered(): int
    {
        $createdBefore = new DateTimeImmutable("-{$this->config->reservationTimeoutMinutes} minutes");
        $expired = 0;

        foreach ($this->orders->getUnansweredIds($createdBefore, self::BATCH_LIMIT) as $orderId) {
            $expired += $this->transactionManager->transaction(function () use ($orderId): int {
                $order = $this->orders->lockById($orderId);

                if ($order === null || $order->status !== OrderStatus::Created) {
                    return 0;
                }

                $this->closeOrder->execute(new CloseOrderDto($order, OrderStatus::Cancelled, CloseReason::ReservationTimeout));

                return 1;
            });
        }

        return $expired;
    }
}
