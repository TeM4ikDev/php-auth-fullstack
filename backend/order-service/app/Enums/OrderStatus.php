<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Created = 'created';
    case StockReserved = 'stock_reserved';
    case PaymentPending = 'payment_pending';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case PaymentFailed = 'payment_failed';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->successors(), true);
    }

    public function isPaid(): bool
    {
        return $this === self::Paid || $this === self::Confirmed;
    }

    public function isAbandoned(): bool
    {
        return $this === self::Cancelled || $this === self::PaymentFailed;
    }

    public function isAwaitingPayment(): bool
    {
        return $this === self::StockReserved || $this === self::PaymentPending;
    }

    private function successors(): array
    {
        return match ($this) {
            self::Created => [self::StockReserved, self::Cancelled],
            self::StockReserved => [self::PaymentPending, self::Cancelled, self::PaymentFailed],
            self::PaymentPending => [self::Paid, self::Confirmed, self::Cancelled, self::PaymentFailed],
            self::Paid => [self::Confirmed],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Completed],
            self::Completed, self::Cancelled, self::PaymentFailed => [],
        };
    }
}
