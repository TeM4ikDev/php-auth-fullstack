<?php

declare(strict_types=1);

namespace App\Services\Saga;

use App\Dto\Order\CloseOrderDto;
use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\CloseReason;
use App\Enums\OrderStage;
use App\Enums\OrderStatus;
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

    public function execute(string $paymentIntentId): bool
    {
        return $this->transactionManager->transaction(function () use ($paymentIntentId): bool {
            $order = $this->orders->lockByPaymentIntentId($paymentIntentId);

            if ($order === null) {
                return false;
            }

            if ($order->status->isAbandoned()) {
                return true;
            }

            if ($order->status !== OrderStatus::PaymentPending) {
                return false;
            }

            if ($order->isPaymentOverdue(new DateTimeImmutable)) {
                $this->closeOrder->execute(new CloseOrderDto($order, OrderStatus::PaymentFailed, CloseReason::PaymentExpired));

                return true;
            }

            $this->orders->setStatus($order->id, OrderStatus::Confirmed);
            $this->history->add(new NewOrderHistoryEntryDto($order->id, OrderStage::Paid));
            $this->outbox->record(OutboxEventDto::orderPaid($order));
            $this->outbox->record(OutboxEventDto::orderConfirmed($order));

            return false;
        });
    }
}
