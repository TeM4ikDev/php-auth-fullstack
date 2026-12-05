<?php

declare(strict_types=1);

namespace App\Services\Saga;

use App\Dto\Order\CloseOrderDto;
use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\CloseReason;
use App\Enums\OrderStage;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Order\CloseOrderService;
use DateTimeImmutable;

final class ConfirmPaymentService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CloseOrderService $closeOrder,
        private readonly OrderHistoryRepositoryInterface $history,
    ) {}

    public function execute(string $paymentIntentId, DateTimeImmutable $paidAt): ?string
    {
        return $this->transactionManager->transaction(function () use ($paymentIntentId, $paidAt): ?string {
            $order = $this->orders->lockByPaymentIntentId($paymentIntentId);

            if ($order === null) {
                return null;
            }

            if ($order->status->isAbandoned()) {
                return $this->owedBack($order);
            }

            if ($order->status !== OrderStatus::PaymentPending) {
                return null;
            }

            if ($order->isPaymentOverdue($paidAt)) {
                $this->closeOrder->execute(new CloseOrderDto($order, OrderStatus::PaymentFailed, CloseReason::PaymentExpired));
                $this->orders->markRefundPending($order->id);

                return $order->id;
            }

            $this->orders->setStatus($order->id, OrderStatus::Confirmed);
            $this->history->add(new NewOrderHistoryEntryDto($order->id, OrderStage::Paid));
            $this->outbox->record(OutboxEventDto::orderPaid($order));
            $this->outbox->record(OutboxEventDto::orderConfirmed($order));

            return null;
        });
    }

    private function owedBack(OrderResponseDto $order): ?string
    {
        if ($order->refundStatus === RefundStatus::Refunded) {
            return null;
        }

        if ($order->refundStatus === null) {
            $this->orders->markRefundPending($order->id);
        }

        return $order->id;
    }
}
