<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\PaginatedResponseDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductResponseDto;
use App\Dto\Product\ProductFiltersDto;

interface ProductRepositoryInterface
{
    public function getList(ProductFiltersDto $filters): PaginatedResponseDto;

    public function getById(int $storeId, int $id): ?ProductResponseDto;

    public function getByIdOrSlug(int $storeId, string $idOrSlug): ?ProductResponseDto;

    public function existsSku(int $storeId, string $sku): bool;

    public function existsSlug(int $storeId, string $slug): bool;

    /** Создаёт товар + его нулевую строку stock. */
    public function create(int $storeId, ProductDto $data): ProductResponseDto;

    public function update(int $storeId, int $id, ProductDto $data): ProductResponseDto;

    public function softDelete(int $storeId, int $id): bool;

    /** @param array<string, mixed> $attributeValues code => значение */
    public function syncAttributeValues(int $categoryId, int $productId, array $attributeValues): void;

    /** @param list<int> $ids @return array<int, int> productId => storeId, без скоупа по сторy (для проверки cross-store заказа) */
    public function getStoreIdsByIds(array $ids): array;
}
