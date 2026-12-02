<?php

declare(strict_types=1);

namespace App\Enums;

enum StripeEventType: string
{
    case PaymentSucceeded = 'payment_intent.succeeded';
    case PaymentFailed = 'payment_intent.payment_failed';
}
