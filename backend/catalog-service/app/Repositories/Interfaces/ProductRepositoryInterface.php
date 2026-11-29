<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\PaginatedResponseDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductFiltersDto;
use App\Dto\Product\ProductResponseDto;

interface ProductRepositoryInterface
{
    public function getList(ProductFiltersDto $filters): PaginatedResponseDto;

    public function getById(int $storeId, int $id): ?ProductResponseDto;

    public function getByIdOrSlug(int $storeId, string $idOrSlug): ?ProductResponseDto;

    public function getImages(int $productId): array;

    public function existsSku(int $storeId, string $sku): bool;

    public function existsSlug(int $storeId, string $slug): bool;

    public function create(int $storeId, ProductDto $data): ProductResponseDto;

    public function update(int $storeId, int $id, ProductDto $data): ?ProductResponseDto;

    public function softDelete(int $storeId, int $id): bool;

    public function syncAttributeValues(int $categoryId, int $productId, array $attributeValues): void;

    public function getStoreIdsByIds(array $ids): array;
}
