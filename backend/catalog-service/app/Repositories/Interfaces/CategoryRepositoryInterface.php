<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Category\AssignAttributeDto;
use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;

interface CategoryRepositoryInterface
{
    public function getTree(int $storeId): array;

    public function getAll(): array;

    public function getById(int $storeId, int $id): ?CategoryResponseDto;

    public function existsSlug(int $storeId, string $slug, ?int $exceptId = null): bool;

    public function hasProducts(int $categoryId): bool;

    public function create(CategoryDto $data): CategoryResponseDto;

    public function update(int $id, CategoryDto $data): ?CategoryResponseDto;

    public function delete(int $storeId, int $id): bool;

    public function getAncestry(int $categoryId): array;

    public function getSubtreeRelativeDepths(int $categoryId): array;

    public function insertClosureRows(array $rows): void;

    public function deleteExternalClosureRows(array $descendantIds): void;

    public function getAttributes(int $categoryId): array;

    public function assignAttribute(AssignAttributeDto $data): void;
}
