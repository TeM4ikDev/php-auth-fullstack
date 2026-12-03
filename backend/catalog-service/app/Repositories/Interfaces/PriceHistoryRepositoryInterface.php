<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Product\PricePointResponseDto;
use DateTimeInterface;

interface PriceHistoryRepositoryInterface
{
    public function record(int $productId, int $priceMinor): void;

    public function getById(int $productId, int $pointId): ?PricePointResponseDto;

    public function updatePoint(int $pointId, int $priceMinor): void;

    public function isLatest(int $productId, int $pointId): bool;

    public function countByProduct(int $productId): int;

    public function getLatest(int $productId): ?PricePointResponseDto;

    public function delete(int $pointId): void;

    public function getSince(int $productId, DateTimeInterface $since): array;

    public function getLatestBefore(int $productId, DateTimeInterface $before): ?PricePointResponseDto;
}
