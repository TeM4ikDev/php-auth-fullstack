<?php

declare(strict_types=1);

namespace App\Repository;

interface ProcessedEventRepositoryInterface
{
    public function isProcessed(string $eventId): bool;

    public function markProcessed(string $eventId, string $routingKey): void;
}
