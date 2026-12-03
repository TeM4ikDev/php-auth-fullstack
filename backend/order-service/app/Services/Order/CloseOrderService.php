<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\CloseOrderDto;
use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\CloseReason;
use App\Enums\OrderStage;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;

final class CloseOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly OrderHistoryRepositoryInterface $history,
    ) {}

    public function execute(CloseOrderDto $data): void
    {
        $order = $data->order;

        if (! $order->status->canTransitionTo($data->status)) {
            throw new InvalidStatusTransitionException($order->status, $data->status);
        }

        $this->orders->close($order->id, $data->status, $data->reason);
        $this->history->add(new NewOrderHistoryEntryDto(
            $order->id,
            $data->status === OrderStatus::PaymentFailed ? OrderStage::PaymentFailed : OrderStage::Cancelled,
        ));

        if ($order->status->isPaid()) {
            $this->orders->markRefundPending($order->id);
            $this->outbox->record(OutboxEventDto::stockReturnRequested($order->id, $data->reason));
        } elseif ($data->reason !== CloseReason::InsufficientStock) {
            $this->outbox->record(OutboxEventDto::stockReleaseRequested($order->id, $data->reason));
        }

        $this->outbox->record($data->status === OrderStatus::PaymentFailed
            ? OutboxEventDto::orderPaymentFailed($order, $data->reason)
            : OutboxEventDto::orderCancelled($order, $data->reason));
    }
}
