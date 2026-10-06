<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Dto\Category\CategoryDto;
use App\Models\CategoryClosure;
use App\Models\Store;
use App\Services\Category\CreateCategoryService;
use App\Services\Category\UpdateCategoryService;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\RealDatabaseTestCase;

final class CategoryServicesTest extends RealDatabaseTestCase
{
    private CreateCategoryService $create;

    private UpdateCategoryService $update;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->create = $this->app->make(CreateCategoryService::class);
        $this->update = $this->app->make(UpdateCategoryService::class);
        $this->storeId = Store::create(['name' => 'Store', 'slug' => 'store-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
    }

    #[Test]
    public function it_creates_a_root_category_with_a_self_closure_row(): void
    {
        $dto = $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'Electronics', slug: 'electronics'));

        self::assertSame('electronics', $dto->slug);
        self::assertNull($dto->parentId);

        $closure = CategoryClosure::query()->where('descendant_id', $dto->id)->get();
        self::assertCount(1, $closure);
        self::assertSame($dto->id, $closure[0]->ancestor_id);
        self::assertSame($dto->id, $closure[0]->descendant_id);
        self::assertSame(0, $closure[0]->depth);
    }

    #[Test]
    public function it_creates_a_child_category_inheriting_the_parents_ancestry(): void
    {
        $root = $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'Electronics', slug: 'electronics'));
        $child = $this->create->execute($this->storeId, new CategoryDto(parentId: $root->id, name: 'Phones', slug: 'phones'));

        $ancestorIds = CategoryClosure::query()->where('descendant_id', $child->id)->pluck('ancestor_id')->all();

        self::assertContains($root->id, $ancestorIds);
        self::assertContains($child->id, $ancestorIds);
    }

    #[Test]
    public function it_rejects_a_duplicate_slug_within_the_same_store(): void
    {
        $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'Electronics', slug: 'electronics'));

        try {
            $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'Electronics Again', slug: 'electronics'));
            self::fail('Expected a 409 abort.');
        } catch (HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }
    }

    #[Test]
    public function moving_a_category_rebuilds_its_external_closure_rows(): void
    {
        $a = $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'A', slug: 'a'));
        $b = $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'B', slug: 'b'));
        $child = $this->create->execute($this->storeId, new CategoryDto(parentId: $a->id, name: 'Child', slug: 'child'));

        $updated = $this->update->execute($this->storeId, $child->id, new CategoryDto(parentId: $b->id, name: 'Child', slug: 'child'));

        $ancestorIds = CategoryClosure::query()->where('descendant_id', $child->id)->pluck('ancestor_id')->all();

        self::assertContains($b->id, $ancestorIds);
        self::assertNotContains($a->id, $ancestorIds);
        self::assertContains($child->id, $ancestorIds); // self-строка не трогается переносом
        self::assertSame($b->id, $updated->parentId);
    }

    #[Test]
    public function it_rejects_making_a_category_a_child_of_its_own_descendant(): void
    {
        $root = $this->create->execute($this->storeId, new CategoryDto(parentId: null, name: 'Root', slug: 'root'));
        $child = $this->create->execute($this->storeId, new CategoryDto(parentId: $root->id, name: 'Child', slug: 'child'));

        try {
            $this->update->execute($this->storeId, $root->id, new CategoryDto(parentId: $child->id, name: 'Root', slug: 'root'));
            self::fail('Expected a 422 abort.');
        } catch (HttpException $e) {
            self::assertSame(422, $e->getStatusCode());
        }
    }
}
