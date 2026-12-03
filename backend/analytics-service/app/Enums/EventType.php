<?php

declare(strict_types=1);

namespace App\Enums;

enum EventType: string
{
    case UserRegistered = 'user.registered';
    case OrderCreated = 'order.created';
    case OrderPaid = 'order.paid';
    case OrderCompleted = 'order.completed';
    case OrderCancelled = 'order.cancelled';
    case OrderPaymentFailed = 'order.payment_failed';
    case SearchPerformed = 'search.performed';
}
