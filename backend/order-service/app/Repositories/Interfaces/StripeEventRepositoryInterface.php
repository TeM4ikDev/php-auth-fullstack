<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface StripeEventRepositoryInterface
{
    public function isProcessed(string $eventId): bool;

    public function markProcessed(string $eventId, string $type): void;
}
