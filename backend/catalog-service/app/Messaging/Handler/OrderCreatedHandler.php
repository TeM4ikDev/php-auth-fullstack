<?php

declare(strict_types=1);

namespace App\Messaging\Handler;

use App\Models\ProcessedEvent;
use App\Services\Stock\ReserveStockService;
use Illuminate\Support\Facades\DB;

/** Тонкий, как контроллер: разобрать payload, проверить идемпотентность, вызвать один сервис. */
final class OrderCreatedHandler
{
    public function __construct(private readonly ReserveStockService $reserveStock)
    {
    }

    public function handle(string $eventId, array $payload): void
    {
        DB::transaction(function () use ($eventId, $payload): void {
            if (!ProcessedEvent::markProcessedIfNew($eventId, 'order.created')) {
                return;
            }

            $items = array_map(
                static fn (array $item): array => [
                    'productId' => (int) $item['productId'],
                    'quantity' => (int) $item['quantity'],
                ],
                (array) $payload['items'],
            );

            $this->reserveStock->execute((string) $payload['orderId'], (int) $payload['storeId'], $items);
        });
    }
}
