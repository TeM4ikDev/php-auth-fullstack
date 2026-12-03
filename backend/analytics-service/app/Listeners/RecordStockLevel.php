<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StockLevelReceived;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class RecordStockLevel
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function handle(StockLevelReceived $event): void
    {
        $this->products->saveStock($event->stock);
    }
}
