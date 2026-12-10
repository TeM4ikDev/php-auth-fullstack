<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Product\ProductSnapshotDto;
use App\Dto\Product\ProductSnapshotResponseDto;
use App\Enums\ProductStatus;
use App\Models\ProductSnapshot;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;
use DateTimeInterface;

final class ProductSnapshotRepository implements ProductSnapshotRepositoryInterface
{
    private const UNKNOWN_STORE = 0;

    public function lockById(int $productId): ?ProductSnapshotResponseDto
    {
        $product = ProductSnapshot::query()->whereKey($productId)->lockForUpdate()->first();

        return $product !== null ? ProductSnapshotResponseDto::fromModel($product) : null;
    }

    public function getByIds(array $productIds): array
    {
        $products = [];

        foreach (ProductSnapshot::query()->whereKey($productIds)->get() as $product) {
            $products[$product->product_id] = ProductSnapshotResponseDto::fromModel($product);
        }

        return $products;
    }

    public function save(ProductSnapshotDto $product): void
    {
        ProductSnapshot::query()->updateOrCreate(['product_id' => $product->productId], $product->toArray());
    }

    public function markDeleted(int $productId, DateTimeInterface $occurredAt): void
    {
        ProductSnapshot::query()->upsert(
            [[
                'product_id' => $productId,
                'store_id' => self::UNKNOWN_STORE,
                'name' => '',
                'price_minor' => 0,
                'currency' => '',
                'status' => ProductStatus::Deleted->value,
                'source_occurred_at' => $occurredAt,
            ]],
            ['product_id'],
            ['status', 'source_occurred_at'],
        );
    }
}
