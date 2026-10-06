<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;

interface CategoryRepositoryInterface
{
    /** @return list<CategoryResponseDto> */
    public function getTree(int $storeId): array;

    public function getById(int $storeId, int $id): ?CategoryResponseDto;

    public function existsSlug(int $storeId, string $slug, ?int $exceptId = null): bool;

    public function create(int $storeId, CategoryDto $data): CategoryResponseDto;

    public function update(int $storeId, int $id, CategoryDto $data): CategoryResponseDto;

    public function delete(int $storeId, int $id): bool;

    /** Closure-строки категории-предка (включая саму категорию, depth=0) — для forNewNode()/forSubtreeMove(). @return list<array{ancestor_id: int, depth: int}> */
    public function getAncestry(int $categoryId): array;

    /** Глубина узлов поддерева относительно самого узла (depth=0) — для перемещения поддерева. @return list<array{descendant_id: int, depth: int}> */
    public function getSubtreeRelativeDepths(int $categoryId): array;

    /** @param list<array{ancestor_id: int, descendant_id: int, depth: int}> $rows */
    public function insertClosureRows(array $rows): void;

    /** Удаляет внешние строки (предок вне поддерева -> узел внутри) перед пересчётом после переноса родителя. @param list<int> $descendantIds */
    public function deleteExternalClosureRows(array $descendantIds): void;

    /** @return list<CategoryAttributeResponseDto> */
    public function getAttributes(int $categoryId): array;

    public function assignAttribute(int $categoryId, int $attributeId, bool $isRequired, int $position): void;
}
