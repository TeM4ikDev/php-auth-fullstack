<?php

declare(strict_types=1);

namespace App\Http\Resources;

/** Общая обёртка {data, total} для всех списочных ответов — формат, который ждёт Refine data provider. */
final class CollectionResource
{
    /** @param list<array> $items */
    public static function wrap(array $items, int $total): array
    {
        return ['data' => $items, 'total' => $total];
    }
}
