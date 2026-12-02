<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Product\ProductSnapshotDto;
use App\Dto\Product\ProductSnapshotResponseDto;
use DateTimeInterface;

interface ProductSnapshotRepositoryInterface
{
    public function lockById(int $productId): ?ProductSnapshotResponseDto;

    public function getByIds(array $productIds): array;

    public function save(ProductSnapshotDto $product): void;

    public function markDeleted(int $productId, DateTimeInterface $occurredAt): void;
}
