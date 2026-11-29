<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\Product;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class CategoryErrorsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private const MISSING_ID = 999999;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = $this->actAsAdminOfNewStore();
    }

    #[Test]
    public function a_taken_slug_is_a_conflict(): void
    {
        $this->createCategory('phones');

        $this->postJson($this->url(), ['name' => 'Phones', 'slug' => 'phones'])
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Category slug "phones" is already taken in this store.']);
    }

    #[Test]
    public function renaming_to_a_taken_slug_is_a_conflict(): void
    {
        $this->createCategory('phones');
        $id = $this->createCategory('laptops');

        $this->patchJson($this->url("/{$id}"), ['name' => 'Laptops', 'slug' => 'phones'])->assertStatus(409);
    }

    #[Test]
    public function a_missing_parent_is_not_found(): void
    {
        $this->postJson($this->url(), ['name' => 'Phones', 'slug' => 'phones', 'parentId' => self::MISSING_ID])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Parent category not found.']);

        $id = $this->createCategory('laptops');

        $this->patchJson($this->url("/{$id}"), ['name' => 'Laptops', 'slug' => 'laptops', 'parentId' => self::MISSING_ID])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Parent category not found.']);
    }

    #[Test]
    public function updating_or_deleting_a_missing_category_is_not_found(): void
    {
        $this->patchJson($this->url('/'.self::MISSING_ID), ['name' => 'X', 'slug' => 'x'])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Category not found.']);

        $this->deleteJson($this->url('/'.self::MISSING_ID))
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Category not found.']);
    }

    #[Test]
    public function a_category_cannot_become_its_own_descendant(): void
    {
        $root = $this->createCategory('root');
        $child = $this->createCategory('child', $root);

        $this->patchJson($this->url("/{$root}"), ['name' => 'Root', 'slug' => 'root', 'parentId' => $child])
            ->assertStatus(422)
            ->assertExactJson(['error' => 'Category cannot be its own ancestor.']);
    }

    #[Test]
    public function assigning_needs_an_existing_category_and_attribute(): void
    {
        $category = $this->createCategory('phones');
        $attribute = Attribute::create(['store_id' => $this->storeId, 'code' => 'color', 'name' => 'Color', 'type' => 'string'])->id;

        $this->postJson($this->url('/'.self::MISSING_ID.'/attributes'), ['attributeId' => $attribute])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Category not found.']);

        $this->postJson($this->url("/{$category}/attributes"), ['attributeId' => self::MISSING_ID])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Attribute not found.']);

        $this->postJson($this->url("/{$category}/attributes"), ['attributeId' => $attribute])->assertStatus(204);
        $this->getJson($this->url("/{$category}/attributes"))->assertOk()->assertJsonPath('total', 1);
    }

    #[Test]
    public function an_empty_category_can_be_deleted(): void
    {
        $id = $this->createCategory('phones');

        $this->deleteJson($this->url("/{$id}"))->assertStatus(204);

        self::assertNull(Category::query()->find($id));
    }

    #[Test]
    public function a_category_with_products_in_its_subtree_cannot_be_deleted(): void
    {
        $root = $this->createCategory('root');
        $child = $this->createCategory('child', $root);
        Product::create([
            'store_id' => $this->storeId,
            'category_id' => $child,
            'sku' => 'SKU-1',
            'slug' => 'product-1',
            'name' => 'Product',
            'price_minor' => 100,
            'currency' => 'USD',
            'status' => 'active',
        ]);

        $this->deleteJson($this->url("/{$root}"))
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Category or its subcategories still have products.']);
    }

    #[Test]
    public function attributes_of_a_category_from_another_store_are_not_visible(): void
    {
        $otherStore = $this->createStore();
        $foreignCategory = Category::create(['store_id' => $otherStore, 'parent_id' => null, 'name' => 'Foreign', 'slug' => 'foreign', 'position' => 0])->id;
        $foreignAttribute = Attribute::create(['store_id' => $otherStore, 'code' => 'secret', 'name' => 'Secret', 'type' => 'string'])->id;
        CategoryAttribute::create(['category_id' => $foreignCategory, 'attribute_id' => $foreignAttribute, 'is_required' => false, 'position' => 0]);

        $this->getJson($this->url("/{$foreignCategory}/attributes"))
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Category not found.']);
    }

    private function createCategory(string $slug, ?int $parentId = null): int
    {
        return $this->postJson($this->url(), ['name' => $slug, 'slug' => $slug, 'parentId' => $parentId])
            ->assertStatus(201)
            ->json('data.id');
    }

    private function url(string $path = ''): string
    {
        return "/api/catalog/admin/categories{$path}?storeId={$this->storeId}";
    }
}
