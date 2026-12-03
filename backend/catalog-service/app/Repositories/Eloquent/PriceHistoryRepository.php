<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Product\PricePointResponseDto;
use App\Models\ProductPriceHistory;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use DateTimeInterface;

final class PriceHistoryRepository implements PriceHistoryRepositoryInterface
{
    public function record(int $productId, int $priceMinor): void
    {
        ProductPriceHistory::create([
            'product_id' => $productId,
            'price_minor' => $priceMinor,
            'recorded_at' => now(),
        ]);
    }

    public function getById(int $productId, int $pointId): ?PricePointResponseDto
    {
        $point = ProductPriceHistory::query()->where('product_id', $productId)->whereKey($pointId)->first();

        return $point !== null ? PricePointResponseDto::fromModel($point) : null;
    }

    public function updatePoint(int $pointId, int $priceMinor): void
    {
        ProductPriceHistory::query()->whereKey($pointId)->update(['price_minor' => $priceMinor]);
    }

    public function isLatest(int $productId, int $pointId): bool
    {
        $latestId = ProductPriceHistory::query()
            ->where('product_id', $productId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->value('id');

        return $latestId === $pointId;
    }

    public function countByProduct(int $productId): int
    {
        return ProductPriceHistory::query()->where('product_id', $productId)->count();
    }

    public function getLatest(int $productId): ?PricePointResponseDto
    {
        $point = ProductPriceHistory::query()
            ->where('product_id', $productId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        return $point !== null ? PricePointResponseDto::fromModel($point) : null;
    }

    public function delete(int $pointId): void
    {
        ProductPriceHistory::query()->whereKey($pointId)->delete();
    }

    public function getSince(int $productId, DateTimeInterface $since): array
    {
        return ProductPriceHistory::query()
            ->where('product_id', $productId)
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get()
            ->map(PricePointResponseDto::fromModel(...))
            ->all();
    }

    public function getLatestBefore(int $productId, DateTimeInterface $before): ?PricePointResponseDto
    {
        $point = ProductPriceHistory::query()
            ->where('product_id', $productId)
            ->where('recorded_at', '<', $before)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        return $point !== null ? PricePointResponseDto::fromModel($point) : null;
    }
}
