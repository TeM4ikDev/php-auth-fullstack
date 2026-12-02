<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface IdempotencyKeyRepositoryInterface
{
    public function claim(int $userId, string $key): bool;

    public function getOrderId(int $userId, string $key): ?string;

    public function remember(int $userId, string $key, string $orderId): void;

    public function forget(int $userId, string $key): void;
}
