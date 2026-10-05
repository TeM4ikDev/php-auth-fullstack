<?php

declare(strict_types=1);

namespace App\Domain\Category;

use App\Domain\Exception\CategoryCycleException;

final class ClosurePathCalculator
{
    /**
     * @param list<array{ancestor_id: int, depth: int}> $parentAncestry строки closure родителя
     *        (включая сам родитель с depth 0); для корневого узла — пустой массив
     * @return list<array{ancestor_id: int, descendant_id: int, depth: int}>
     */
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

    /**
     * Нельзя сделать категорию потомком самой себя или собственного потомка.
     *
     * @param list<int> $descendantIds все descendant_id перемещаемого узла (включая сам узел)
     */
    public static function assertNoCycle(int $categoryId, int $newParentId, array $descendantIds): void
    {
        if ($newParentId === $categoryId || in_array($newParentId, $descendantIds, true)) {
            throw new CategoryCycleException();
        }
    }

    /**
     * Пересчёт closure для перемещённого поддерева. Возвращает только строки «внешний предок →
     * узел поддерева» — ровно те, что нужно вставить взамен удалённых старых внешних строк.
     * Внутренние связи поддерева (узел → его собственные потомки, включая self-строки с depth=0)
     * переносом родителя не затрагиваются и не должны ни удаляться, ни пересоздаваться.
     *
     * @param list<array{descendant_id: int, depth: int}> $subtreeRelativeDepths глубина внутри
     *        поддерева относительно перемещаемого узла (0 для самого узла)
     * @param list<array{ancestor_id: int, depth: int}> $newParentAncestry строки closure нового
     *        родителя (включая его самого с depth 0); пустой массив — узел становится корневым
     * @return list<array{ancestor_id: int, descendant_id: int, depth: int}>
     */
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
