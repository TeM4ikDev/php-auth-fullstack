<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Ingest\StockLevelDto;

final readonly class StockLevelReceived
{
    public function __construct(public StockLevelDto $stock) {}
}
