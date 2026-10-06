<?php

declare(strict_types=1);

namespace App\Messaging\Handler;

use App\Models\ProcessedEvent;
use App\Services\Stock\ReleaseStockService;
use Illuminate\Support\Facades\DB;

final class StockReleaseRequestedHandler
{
    public function __construct(private readonly ReleaseStockService $releaseStock)
    {
    }

    public function handle(string $eventId, array $payload): void
    {
        DB::transaction(function () use ($eventId, $payload): void {
            if (!ProcessedEvent::markProcessedIfNew($eventId, 'stock.release_requested')) {
                return;
            }

            $this->releaseStock->execute((string) $payload['orderId'], (string) ($payload['reason'] ?? 'order_cancelled'));
        });
    }
}
