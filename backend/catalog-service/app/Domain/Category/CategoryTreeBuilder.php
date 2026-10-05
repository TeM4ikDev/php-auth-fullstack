<?php

declare(strict_types=1);

namespace App\Domain\Category;

final class CategoryTreeBuilder
{
    /**
     * @param list<array{id: int, parent_id: ?int}> $rows плоский список, порядок — как в $rows
     * @return list<array{id: int, parent_id: ?int, children: array}> корневые узлы с вложенными children
     */
    public static function build(array $rows): array
    {
        $byParent = [];

        foreach ($rows as $row) {
            // 0 — безопасный сентинел для «нет родителя»: id категорий всегда положительны
            $byParent[$row['parent_id'] ?? 0][] = $row;
        }

        $attach = static function (array $node) use (&$attach, $byParent): array {
            $children = $byParent[$node['id']] ?? [];
            $node['children'] = array_map($attach, $children);

            return $node;
        };

        $roots = $byParent[0] ?? [];

        return array_map($attach, $roots);
    }
}
