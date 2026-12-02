<?php

declare(strict_types=1);

namespace App\Enums;

enum CloseReason: string
{
    case CancelledByUser = 'order_cancelled';
    case InsufficientStock = 'insufficient_stock';
    case ReservationTimeout = 'reservation_timeout';
    case PaymentExpired = 'payment_expired';
}
