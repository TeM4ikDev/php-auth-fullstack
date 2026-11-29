<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Dto\Category\CategoryAncestorDto;
use App\Dto\Category\CategorySubtreeNodeDto;
use App\Dto\Category\ClosureRowDto;
use App\Exceptions\CategoryCycleException;
use App\Services\Category\ClosurePathCalculator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ClosurePathCalculatorTest extends TestCase
{
    private ClosurePathCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ClosurePathCalculator;
    }

    #[Test]
    public function a_root_category_only_references_itself(): void
    {
        self::assertEquals([new ClosureRowDto(10, 10, 0)], $this->calculator->forNewNode(10, []));
    }

    #[Test]
    public function a_child_inherits_its_parents_ancestry(): void
    {
        $rows = $this->calculator->forNewNode(10, [new CategoryAncestorDto(2, 0), new CategoryAncestorDto(1, 1)]);

        self::assertEquals(
            [new ClosureRowDto(2, 10, 1), new ClosureRowDto(1, 10, 2), new ClosureRowDto(10, 10, 0)],
            $rows,
        );
    }

    #[Test]
    public function a_category_cannot_become_its_own_parent(): void
    {
        $this->expectException(CategoryCycleException::class);

        $this->calculator->assertNoCycle(1, 1, [1]);
    }

    #[Test]
    public function a_category_cannot_move_under_its_own_descendant(): void
    {
        $this->expectException(CategoryCycleException::class);

        $this->calculator->assertNoCycle(1, 3, [1, 2, 3]);
    }

    #[Test]
    public function an_unrelated_parent_is_allowed(): void
    {
        $this->expectNotToPerformAssertions();

        $this->calculator->assertNoCycle(1, 99, [1, 2, 3]);
    }

    #[Test]
    public function moving_a_subtree_links_every_member_to_the_new_ancestors(): void
    {
        $rows = $this->calculator->forSubtreeMove(
            [new CategorySubtreeNodeDto(100, 0), new CategorySubtreeNodeDto(101, 1)],
            [new CategoryAncestorDto(5, 0), new CategoryAncestorDto(4, 1)],
        );

        self::assertEquals(
            [
                new ClosureRowDto(5, 100, 1),
                new ClosureRowDto(5, 101, 2),
                new ClosureRowDto(4, 100, 2),
                new ClosureRowDto(4, 101, 3),
            ],
            $rows,
        );
    }

    #[Test]
    public function moving_a_subtree_to_the_root_adds_no_external_rows(): void
    {
        self::assertSame([], $this->calculator->forSubtreeMove([new CategorySubtreeNodeDto(100, 0)], []));
    }
}
