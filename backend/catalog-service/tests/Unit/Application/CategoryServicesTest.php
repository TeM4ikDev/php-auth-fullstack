<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Service\CreateCategory;
use App\Application\Service\UpdateCategory;
use App\Domain\Entity;
use App\Domain\Exception\CategoryCycleException;
use App\Domain\Exception\DuplicateKeyException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryCatalogRepository;

final class CategoryServicesTest extends TestCase
{
    private InMemoryCatalogRepository $repository;

    private CreateCategory $create;

    private UpdateCategory $update;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCatalogRepository();
        $this->create = new CreateCategory($this->repository);
        $this->update = new UpdateCategory($this->repository);
    }

    #[Test]
    public function it_creates_a_root_category_with_a_self_closure_row(): void
    {
        $dto = $this->create->handle(storeId: 1, parentId: null, name: 'Electronics', slug: 'electronics');

        self::assertSame('electronics', $dto->slug);
        self::assertNull($dto->parentId);

        $closure = $this->repository->findBy(Entity::CategoryClosure, [['descendant_id', '=', $dto->id]]);
        self::assertCount(1, $closure);
        self::assertSame($dto->id, $closure[0]['ancestor_id']);
        self::assertSame($dto->id, $closure[0]['descendant_id']);
        self::assertSame(0, $closure[0]['depth']);
    }

    #[Test]
    public function it_creates_a_child_category_inheriting_the_parents_ancestry(): void
    {
        $root = $this->create->handle(1, null, 'Electronics', 'electronics');
        $child = $this->create->handle(1, $root->id, 'Phones', 'phones');

        $closure = $this->repository->findBy(Entity::CategoryClosure, [['descendant_id', '=', $child->id]]);
        $ancestorIds = array_column($closure, 'ancestor_id');

        self::assertContains($root->id, $ancestorIds);
        self::assertContains($child->id, $ancestorIds);
    }

    #[Test]
    public function it_rejects_a_duplicate_slug_within_the_same_store(): void
    {
        $this->create->handle(1, null, 'Electronics', 'electronics');

        $this->expectException(DuplicateKeyException::class);

        $this->create->handle(1, null, 'Electronics Again', 'electronics');
    }

    #[Test]
    public function moving_a_category_rebuilds_its_external_closure_rows(): void
    {
        $a = $this->create->handle(1, null, 'A', 'a');
        $b = $this->create->handle(1, null, 'B', 'b');
        $child = $this->create->handle(1, $a->id, 'Child', 'child');

        $this->update->handle(1, $child->id, 'Child', 'child', $b->id);

        $closure = $this->repository->findBy(Entity::CategoryClosure, [['descendant_id', '=', $child->id]]);
        $ancestorIds = array_column($closure, 'ancestor_id');

        self::assertContains($b->id, $ancestorIds);
        self::assertNotContains($a->id, $ancestorIds);
        self::assertContains($child->id, $ancestorIds); // self-строка не трогается переносом

        $updated = $this->repository->find(Entity::Category, $child->id);
        self::assertSame($b->id, $updated['parent_id']);
    }

    #[Test]
    public function it_rejects_making_a_category_a_child_of_its_own_descendant(): void
    {
        $root = $this->create->handle(1, null, 'Root', 'root');
        $child = $this->create->handle(1, $root->id, 'Child', 'child');

        $this->expectException(CategoryCycleException::class);

        $this->update->handle(1, $root->id, 'Root', 'root', $child->id);
    }
}
