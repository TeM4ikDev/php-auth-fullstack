<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Category\CategoryTreeBuilder;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CategoryTreeBuilderTest extends TestCase
{
    #[Test]
    public function it_builds_a_two_level_tree(): void
    {
        $rows = [
            ['id' => 1, 'parent_id' => null],
            ['id' => 2, 'parent_id' => null],
            ['id' => 3, 'parent_id' => 1],
            ['id' => 4, 'parent_id' => 1],
            ['id' => 5, 'parent_id' => 2],
        ];

        $tree = CategoryTreeBuilder::build($rows);

        self::assertCount(2, $tree);
        self::assertSame(1, $tree[0]['id']);
        self::assertCount(2, $tree[0]['children']);
        self::assertSame([3, 4], array_column($tree[0]['children'], 'id'));
        self::assertSame([], $tree[0]['children'][0]['children']);
        self::assertSame(2, $tree[1]['id']);
        self::assertCount(1, $tree[1]['children']);
    }

    #[Test]
    public function it_returns_an_empty_tree_for_no_rows(): void
    {
        self::assertSame([], CategoryTreeBuilder::build([]));
    }

    #[Test]
    public function orphaned_rows_with_an_unknown_parent_are_dropped_not_crashed_on(): void
    {
        // parent_id=99 не существует в наборе — узел просто не попадёт в дерево.
        $tree = CategoryTreeBuilder::build([
            ['id' => 1, 'parent_id' => null],
            ['id' => 2, 'parent_id' => 99],
        ]);

        self::assertCount(1, $tree);
        self::assertSame(1, $tree[0]['id']);
    }
}
