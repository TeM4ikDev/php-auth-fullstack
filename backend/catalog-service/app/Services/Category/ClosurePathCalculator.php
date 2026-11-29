<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\ClosureRowDto;
use App\Exceptions\CategoryCycleException;

final class ClosurePathCalculator
{
    public function forNewNode(int $newCategoryId, array $parentAncestry): array
    {
        $rows = [];

        foreach ($parentAncestry as $ancestor) {
            $rows[] = new ClosureRowDto($ancestor->ancestorId, $newCategoryId, $ancestor->depth + 1);
        }

        $rows[] = new ClosureRowDto($newCategoryId, $newCategoryId, 0);

        return $rows;
    }

    public function assertNoCycle(int $categoryId, int $newParentId, array $descendantIds): void
    {
        if ($newParentId === $categoryId || in_array($newParentId, $descendantIds, true)) {
            throw new CategoryCycleException;
        }
    }

    public function forSubtreeMove(array $subtree, array $newParentAncestry): array
    {
        $rows = [];

        foreach ($newParentAncestry as $ancestor) {
            foreach ($subtree as $node) {
                $rows[] = new ClosureRowDto($ancestor->ancestorId, $node->descendantId, $ancestor->depth + 1 + $node->depth);
            }
        }

        return $rows;
    }
}
