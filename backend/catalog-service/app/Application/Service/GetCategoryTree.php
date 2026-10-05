<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\CategoryDto;
use App\Domain\Category\CategoryTreeBuilder;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;

final class GetCategoryTree
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    /** @return list<CategoryDto> */
    public function handle(int $storeId): array
    {
        $rows = $this->repository->findBy(Entity::Category, [['store_id', '=', $storeId]], ['position' => 'asc']);

        if ($rows === []) {
            return [];
        }

        $rowsById = [];

        foreach ($rows as $row) {
            $rowsById[(int) $row['id']] = $row;
        }

        $flatForTree = array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'parent_id' => $row['parent_id'] !== null ? (int) $row['parent_id'] : null],
            $rows,
        );

        $tree = CategoryTreeBuilder::build($flatForTree);

        return array_map(fn (array $node) => $this->toDto($node, $rowsById), $tree);
    }

    private function toDto(array $node, array $rowsById): CategoryDto
    {
        $children = array_map(fn (array $child) => $this->toDto($child, $rowsById), $node['children']);

        return CategoryDto::fromRow($rowsById[$node['id']], $children);
    }
}
