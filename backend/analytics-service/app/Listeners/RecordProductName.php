<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProductNameReceived;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class RecordProductName
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    public function handle(ProductNameReceived $event): void
    {
        $this->products->saveName($event->product);
    }
}
