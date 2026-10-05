<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging\Handler;

use App\Application\Service\ReleaseStock;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\ProcessedEventGuard;

final class StockReleaseRequestedHandler
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly ProcessedEventGuard $guard,
        private readonly ReleaseStock $releaseStock,
    ) {
    }

    public function handle(string $eventId, array $payload): void
    {
        $this->repository->transaction(function () use ($eventId, $payload): void {
            if (!$this->guard->markProcessed($eventId, 'stock.release_requested')) {
                return;
            }

            $this->releaseStock->handle((string) $payload['orderId'], (string) ($payload['reason'] ?? 'order_cancelled'));
        });
    }
}
