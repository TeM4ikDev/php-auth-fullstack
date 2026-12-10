<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Ingest\StockLevelDto;
use App\Events\StockLevelReceived;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use DateTimeImmutable;

final class RecordStockLevel
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function handle(StockLevelReceived $event): void
    {
        $this->products->saveStock(new StockLevelDto(
            $event->productId,
            $event->available,
            new DateTimeImmutable($event->occurredAt),
        ));
    }
}
