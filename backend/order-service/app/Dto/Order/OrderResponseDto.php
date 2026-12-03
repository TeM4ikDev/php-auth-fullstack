<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Enums\OrderStage;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\OrderItem;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Model;

final readonly class OrderResponseDto
{
    public function __construct(
        public string $id,
        public int $userId,
        public string $userEmail,
        public int $storeId,
        public OrderStatus $status,
        public int $totalMinor,
        public string $currency,
        public array $items,
        public ?string $paymentIntentId,
        public ?string $clientSecret,
        public ?DateTimeImmutable $paymentExpiresAt,
        public ?string $failureReason,
        public DateTimeImmutable $createdAt,
        public ?string $trackingNumber = null,
        public array $history = [],
        public ?RefundStatus $refundStatus = null,
    ) {}

    public static function fromModel(Order $order): self
    {
        assert($order->created_at !== null);

        return new self(
            id: $order->id,
            userId: $order->user_id,
            userEmail: $order->user_email,
            storeId: $order->store_id,
            status: OrderStatus::from($order->status),
            totalMinor: $order->total_minor,
            currency: $order->currency,
            items: $order->items->map(static function (Model $item): OrderItemResponseDto {
                assert($item instanceof OrderItem);

                return OrderItemResponseDto::fromModel($item);
            })->all(),
            paymentIntentId: $order->payment_intent_id,
            clientSecret: $order->client_secret,
            paymentExpiresAt: $order->payment_expires_at?->toDateTimeImmutable(),
            failureReason: $order->failure_reason,
            createdAt: $order->created_at->toDateTimeImmutable(),
            trackingNumber: $order->tracking_number,
            history: $order->history->map(static function (Model $entry): OrderHistoryEntryResponseDto {
                assert($entry instanceof OrderHistory);

                return OrderHistoryEntryResponseDto::fromModel($entry);
            })->all(),
            refundStatus: $order->refund_status === null ? null : RefundStatus::from($order->refund_status),
        );
    }

    public function stage(): OrderStage
    {
        return match ($this->status) {
            OrderStatus::Created, OrderStatus::StockReserved, OrderStatus::PaymentPending => OrderStage::Placed,
            OrderStatus::Paid, OrderStatus::Confirmed => $this->reached(OrderStage::Packing) ? OrderStage::Packing : OrderStage::Paid,
            OrderStatus::Shipped => $this->latestShippingStage(),
            OrderStatus::Completed => OrderStage::Delivered,
            OrderStatus::Cancelled => OrderStage::Cancelled,
            OrderStatus::PaymentFailed => OrderStage::PaymentFailed,
        };
    }

    public function nextDeliveryStage(): ?OrderStage
    {
        return $this->stage()->next();
    }

    public function withoutClientSecret(): self
    {
        return new self(
            $this->id,
            $this->userId,
            $this->userEmail,
            $this->storeId,
            $this->status,
            $this->totalMinor,
            $this->currency,
            $this->items,
            $this->paymentIntentId,
            null,
            $this->paymentExpiresAt,
            $this->failureReason,
            $this->createdAt,
            $this->trackingNumber,
            $this->history,
            $this->refundStatus,
        );
    }

    private function latestShippingStage(): OrderStage
    {
        foreach ([OrderStage::OutForDelivery, OrderStage::InTransit] as $stage) {
            if ($this->reached($stage)) {
                return $stage;
            }
        }

        return OrderStage::Shipped;
    }

    private function reached(OrderStage $stage): bool
    {
        foreach ($this->history as $entry) {
            if ($entry->stage === $stage) {
                return true;
            }
        }

        return false;
    }

    public function isPaymentOverdue(DateTimeImmutable $now): bool
    {
        return $this->paymentExpiresAt !== null && $this->paymentExpiresAt <= $now;
    }
}
