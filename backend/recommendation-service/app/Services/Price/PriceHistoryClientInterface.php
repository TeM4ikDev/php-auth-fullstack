<?php

declare(strict_types=1);

namespace App\Services\Price;

use App\Dto\Price\PriceHistoryQueryDto;

interface PriceHistoryClientInterface
{
    public function points(PriceHistoryQueryDto $query): array;
}
