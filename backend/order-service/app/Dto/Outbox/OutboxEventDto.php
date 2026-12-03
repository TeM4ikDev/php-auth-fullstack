<?php

declare(strict_types=1);

namespace App\Dto\Outbox;

use App\Dto\Order\OrderItemResponseDto;
use App\Dto\Order\OrderResponseDto;
use App\Enums\CloseReason;
use App\Enums\EventType;

final readonly class OutboxEventDto
{
    public function __construct(
        public EventType $type,
        public array $payload,
    ) {}

    public static function orderCreated(OrderResponseDto $order): self
    {
        return new self(EventType::OrderCreated, self::orderPayload($order) + [
            'storeId' => $order->storeId,
            'items' => array_map(
                static fn (OrderItemResponseDto $item): array => ['productId' => $item->productId, 'quantity' => $item->quantity],
                $order->items,
            ),
        ]);
    }

    public static function orderPaid(OrderResponseDto $order): self
    {
        return new self(EventType::OrderPaid, self::orderPayload($order));
    }

    public static function orderConfirmed(OrderResponseDto $order): self
    {
        return new self(EventType::OrderConfirmed, self::orderPayload($order) + [
            'items' => array_map(
                static fn (OrderItemResponseDto $item): array => [
                    'productId' => $item->productId,
                    'name' => $item->name,
                    'priceMinor' => $item->priceMinor,
                    'quantity' => $item->quantity,
                ],
                $order->items,
            ),
        ]);
    }

    public static function orderShipped(OrderResponseDto $order): self
    {
        return new self(EventType::OrderShipped, self::orderPayload($order) + ['trackingNumber' => $order->trackingNumber]);
    }

    public static function orderCompleted(OrderResponseDto $order): self
    {
        return new self(EventType::OrderCompleted, self::orderPayload($order) + ['trackingNumber' => $order->trackingNumber]);
    }

    public static function orderCancelled(OrderResponseDto $order, CloseReason $reason): self
    {
        return new self(EventType::OrderCancelled, self::orderPayload($order) + [
            'reason' => $reason->value,
            'refund' => $order->status->isPaid(),
        ]);
    }

    public static function orderPaymentFailed(OrderResponseDto $order, CloseReason $reason): self
    {
        return new self(EventType::OrderPaymentFailed, self::orderPayload($order) + ['reason' => $reason->value]);
    }

    public static function orderRefunded(OrderResponseDto $order): self
    {
        return new self(EventType::OrderRefunded, self::orderPayload($order));
    }

    public static function stockReturnRequested(string $orderId, CloseReason $reason): self
    {
        return new self(EventType::StockReturnRequested, ['orderId' => $orderId, 'reason' => $reason->value]);
    }

    public static function stockReleaseRequested(string $orderId, CloseReason $reason): self
    {
        return new self(EventType::StockReleaseRequested, ['orderId' => $orderId, 'reason' => $reason->value]);
    }

    private static function orderPayload(OrderResponseDto $order): array
    {
        return [
            'orderId' => $order->id,
            'userId' => $order->userId,
            'email' => $order->userEmail,
            'totalMinor' => $order->totalMinor,
            'currency' => $order->currency,
        ];
    }
}
