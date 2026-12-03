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

    public function existsSku(int $storeId, string $sku): bool;

    public function existsSlug(int $storeId, string $slug): bool;

    public function create(ProductDto $data, array $attributeValues): ProductResponseDto;

    public function update(int $id, ProductDto $data, ?array $attributeValues): ?ProductResponseDto;

    public function softDelete(int $storeId, int $id): bool;

    public function updatePrice(int $storeId, int $id, int $priceMinor): ?ProductResponseDto;

    public function getStoreIdsByIds(array $ids): array;

    public function getBatchAfterId(int $afterId, int $limit): array;
}
