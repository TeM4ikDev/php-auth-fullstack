<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Ingest\ProductNameDto;
use App\Events\ProductNameReceived;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use DateTimeImmutable;

final class RecordProductName
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function handle(ProductNameReceived $event): void
    {
        $this->products->saveName(new ProductNameDto(
            $event->productId,
            $event->name,
            $event->removed,
            new DateTimeImmutable($event->occurredAt),
        ));
    }
}
