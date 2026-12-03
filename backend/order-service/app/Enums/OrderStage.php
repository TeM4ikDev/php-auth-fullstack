<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStage: string
{
    case Placed = 'placed';
    case Paid = 'paid';
    case Packing = 'packing';
    case Shipped = 'shipped';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case PaymentFailed = 'payment_failed';

    public function next(): ?self
    {
        return match ($this) {
            self::Paid => self::Packing,
            self::Packing => self::Shipped,
            self::Shipped => self::InTransit,
            self::InTransit => self::OutForDelivery,
            self::OutForDelivery => self::Delivered,
            self::Placed, self::Delivered, self::Cancelled, self::PaymentFailed => null,
        };
    }

    public function orderStatus(): ?OrderStatus
    {
        return match ($this) {
            self::Shipped => OrderStatus::Shipped,
            self::Delivered => OrderStatus::Completed,
            default => null,
        };
    }
}
