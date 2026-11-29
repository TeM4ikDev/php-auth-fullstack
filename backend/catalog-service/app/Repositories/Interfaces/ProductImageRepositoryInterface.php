<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Product\ProductImageDto;
use App\Dto\Product\ProductImageResponseDto;

interface ProductImageRepositoryInterface
{
    public function getByProductId(int $productId): array;

    public function getObjectKeysByStore(int $storeId): array;

    public function findObjectKey(int $productId, int $imageId): ?string;

    public function nextPosition(int $productId): int;

    public function create(ProductImageDto $data): ProductImageResponseDto;

    public function delete(int $imageId): void;
}
