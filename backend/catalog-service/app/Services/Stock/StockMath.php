<?php

declare(strict_types=1);

namespace App\Services\Stock;

final class StockMath
{
    public static function available(int $quantity, int $reserved): int
    {
        return $quantity - $reserved;
    }

    /**
     * @param array<int, int> $availableByProductId productId => available
     * @param array<int, int> $requestedByProductId productId => запрошенное количество
     * @return array<int, array{requested: int, available: int}> дефициты, ключ — productId
     */
    public static function findShortages(array $availableByProductId, array $requestedByProductId): array
    {
        $shortages = [];

        foreach ($requestedByProductId as $productId => $requested) {
            $available = $availableByProductId[$productId] ?? 0;

            if ($available < $requested) {
                $shortages[$productId] = ['requested' => $requested, 'available' => $available];
            }
        }

        return $shortages;
    }
}
