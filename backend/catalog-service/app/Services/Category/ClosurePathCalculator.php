<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Exceptions\CategoryCycleException;

final class ClosurePathCalculator
{
    public static function forNewNode(int $newCategoryId, array $parentAncestry): array
    {
        $rows = [];

        foreach ($parentAncestry as $ancestor) {
            $rows[] = [
                'ancestor_id' => $ancestor['ancestor_id'],
                'descendant_id' => $newCategoryId,
                'depth' => $ancestor['depth'] + 1,
            ];
        }

        $rows[] = ['ancestor_id' => $newCategoryId, 'descendant_id' => $newCategoryId, 'depth' => 0];

        return $rows;
    }

    public static function assertNoCycle(int $categoryId, int $newParentId, array $descendantIds): void
    {
        if ($newParentId === $categoryId || in_array($newParentId, $descendantIds, true)) {
            throw new CategoryCycleException;
        }
    }

    public static function forSubtreeMove(array $subtreeRelativeDepths, array $newParentAncestry): array
    {
        $rows = [];

        foreach ($newParentAncestry as $ancestor) {
            foreach ($subtreeRelativeDepths as $member) {
                $rows[] = [
                    'ancestor_id' => $ancestor['ancestor_id'],
                    'descendant_id' => $member['descendant_id'],
                    'depth' => $ancestor['depth'] + 1 + $member['depth'],
                ];
            }
        }

        return $rows;
    }
}
