<?php

declare(strict_types=1);

namespace App\Services\Delivery;

use App\Dto\Delivery\AdvanceDeliveryDto;
use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\OrderStage;
use App\Exceptions\DeliveryNotAvailableException;
use App\Exceptions\OrderNotFoundException;
use App\Exceptions\UnexpectedDeliveryStageException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;

final class AdvanceDeliveryService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OrderHistoryRepositoryInterface $history,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly TrackingNumberGenerator $trackingNumbers,
    ) {}

    public function execute(AdvanceDeliveryDto $data): OrderResponseDto
    {
        return $this->transactionManager->transaction(function () use ($data): OrderResponseDto {
            $order = $this->orders->lockById($data->orderId) ?? throw new OrderNotFoundException;
            $next = $order->nextDeliveryStage() ?? throw new DeliveryNotAvailableException($order->status);

            if ($data->expectedStage !== null && $data->expectedStage !== $next) {
                throw new UnexpectedDeliveryStageException($next);
            }

            $status = $next->orderStatus();

            if ($status !== null) {
                $this->orders->setStatus($order->id, $status);
            }

            if ($next === OrderStage::Shipped) {
                $this->orders->setTrackingNumber(
                    $order->id,
                    $data->trackingNumber ?? $order->trackingNumber ?? $this->trackingNumbers->generate(),
                );
            }

            $this->history->add(new NewOrderHistoryEntryDto($order->id, $next, $data->note));

            $updated = $this->orders->getById($order->id) ?? throw new OrderNotFoundException;
            $this->announce($next, $updated);

            return $updated;
        });
    }

    private function announce(OrderStage $stage, OrderResponseDto $order): void
    {
        if ($stage === OrderStage::Shipped) {
            $this->outbox->record(OutboxEventDto::orderShipped($order));
        }

        if ($stage === OrderStage::Delivered) {
            $this->outbox->record(OutboxEventDto::orderCompleted($order));
        }
    }
}
