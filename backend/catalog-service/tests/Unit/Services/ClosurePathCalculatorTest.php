<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Category\ClosurePathCalculator;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class ClosurePathCalculatorTest extends TestCase
{
    #[Test]
    public function a_root_node_only_gets_a_self_row(): void
    {
        $rows = ClosurePathCalculator::forNewNode(10, []);

        self::assertSame([['ancestor_id' => 10, 'descendant_id' => 10, 'depth' => 0]], $rows);
    }

    #[Test]
    public function a_child_node_inherits_its_parents_ancestry_one_level_deeper(): void
    {
        // Родитель (id=1) — сам себе предок depth=0, и у него есть собственный предок depth=1 (id=5)
        $parentAncestry = [
            ['ancestor_id' => 5, 'depth' => 1],
            ['ancestor_id' => 1, 'depth' => 0],
        ];

        $rows = ClosurePathCalculator::forNewNode(10, $parentAncestry);

        self::assertSame([
            ['ancestor_id' => 5, 'descendant_id' => 10, 'depth' => 2],
            ['ancestor_id' => 1, 'descendant_id' => 10, 'depth' => 1],
            ['ancestor_id' => 10, 'descendant_id' => 10, 'depth' => 0],
        ], $rows);
    }

    #[Test]
    public function it_rejects_making_a_category_its_own_parent(): void
    {
        try {
            ClosurePathCalculator::assertNoCycle(categoryId: 1, newParentId: 1, descendantIds: [1]);
            self::fail('Expected a 422 abort.');
        } catch (HttpException $e) {
            self::assertSame(422, $e->getStatusCode());
        }
    }

    #[Test]
    public function it_rejects_making_a_category_a_child_of_its_own_descendant(): void
    {
        // Узел 1 имеет потомков 1,2,3 — попытка сделать его ребёнком узла 3 создала бы цикл.
        try {
            ClosurePathCalculator::assertNoCycle(categoryId: 1, newParentId: 3, descendantIds: [1, 2, 3]);
            self::fail('Expected a 422 abort.');
        } catch (HttpException $e) {
            self::assertSame(422, $e->getStatusCode());
        }
    }

    #[Test]
    public function moving_under_an_unrelated_node_is_allowed(): void
    {
        ClosurePathCalculator::assertNoCycle(categoryId: 1, newParentId: 99, descendantIds: [1, 2, 3]);
        $this->addToAssertionCount(1); // отсутствие исключения — это и есть проверка
    }

    #[Test]
    public function subtree_move_recomputes_only_the_external_ancestor_rows(): void
    {
        // Перемещаем узел X (relDepth 0) с ребёнком Y (relDepth 1) под новый родитель P,
        // у которого есть собственный предок R (depth 1 относительно P).
        $subtreeRelativeDepths = [
            ['descendant_id' => 100, 'depth' => 0], // X
            ['descendant_id' => 101, 'depth' => 1], // Y
        ];
        $newParentAncestry = [
            ['ancestor_id' => 1, 'depth' => 1], // R
            ['ancestor_id' => 2, 'depth' => 0], // P (сам себе предок)
        ];

        $rows = ClosurePathCalculator::forSubtreeMove($subtreeRelativeDepths, $newParentAncestry);

        self::assertSame([
            ['ancestor_id' => 1, 'descendant_id' => 100, 'depth' => 2],
            ['ancestor_id' => 1, 'descendant_id' => 101, 'depth' => 3],
            ['ancestor_id' => 2, 'descendant_id' => 100, 'depth' => 1],
            ['ancestor_id' => 2, 'descendant_id' => 101, 'depth' => 2],
        ], $rows);
    }

    #[Test]
    public function moving_to_become_a_root_node_produces_no_external_ancestor_rows(): void
    {
        $rows = ClosurePathCalculator::forSubtreeMove([['descendant_id' => 100, 'depth' => 0]], []);

        self::assertSame([], $rows);
    }
}
