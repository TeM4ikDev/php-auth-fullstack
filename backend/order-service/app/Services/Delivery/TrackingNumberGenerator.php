<?php

declare(strict_types=1);

namespace App\Services\Delivery;

final class TrackingNumberGenerator
{
    private const PREFIX = 'NS';

    private const DIGITS = 10;

    public function generate(): string
    {
        return self::PREFIX.str_pad((string) random_int(0, 10 ** self::DIGITS - 1), self::DIGITS, '0', STR_PAD_LEFT);
    }
}
