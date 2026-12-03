<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Ingest\ProductNameDto;

final readonly class ProductNameReceived
{
    public function __construct(public ProductNameDto $product) {}
}
