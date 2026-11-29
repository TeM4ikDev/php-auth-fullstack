<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Dto\Stock\StockShortageDto;

final class StockShortageFinder
{
    public function find(array $availableByProductId, array $requestedByProductId): array
    {
        $shortages = [];

        foreach ($requestedByProductId as $productId => $requested) {
            $available = $availableByProductId[$productId] ?? 0;

            if ($available < $requested) {
                $shortages[] = new StockShortageDto($productId, $requested, $available);
            }
        }

        return $shortages;
    }
}
