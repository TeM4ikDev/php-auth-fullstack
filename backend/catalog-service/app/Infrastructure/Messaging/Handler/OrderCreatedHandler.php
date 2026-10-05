<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging\Handler;

use App\Application\Service\ReserveStock;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Messaging\ProcessedEventGuard;

/** Тонкий, как контроллер: разобрать payload, проверить идемпотентность, вызвать один сервис. */
final class OrderCreatedHandler
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly ProcessedEventGuard $guard,
        private readonly ReserveStock $reserveStock,
    ) {
    }

    public function handle(string $eventId, array $payload): void
    {
        $this->repository->transaction(function () use ($eventId, $payload): void {
            if (!$this->guard->markProcessed($eventId, 'order.created')) {
                return;
            }

            $items = array_map(
                static fn (array $item): array => [
                    'productId' => (int) $item['productId'],
                    'quantity' => (int) $item['quantity'],
                ],
                (array) $payload['items'],
            );

            $this->reserveStock->handle((string) $payload['orderId'], (int) $payload['storeId'], $items);
        });
    }
}
