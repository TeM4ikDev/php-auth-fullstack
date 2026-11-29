<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class PartialUpdateTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = $this->actAsAdminOfNewStore();
    }

    #[Test]
    public function a_product_keeps_the_description_that_was_not_sent(): void
    {
        $categoryId = $this->category('c', null);
        $product = Product::create(['store_id' => $this->storeId, 'category_id' => $categoryId, 'sku' => 'S-1', 'slug' => 's-1', 'name' => 'P', 'description' => 'Kept', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'active']);
        $url = "/api/catalog/admin/products/{$product->id}?storeId={$this->storeId}";
        $payload = ['name' => 'New', 'priceMinor' => 2, 'status' => 'active'];

        $this->patchJson($url, $payload)->assertOk()->assertJsonPath('data.description', 'Kept');
        $this->patchJson($url, $payload + ['description' => null])->assertOk()->assertJsonPath('data.description', null);
    }

    #[Test]
    public function a_category_moves_to_the_root_only_when_the_parent_is_sent_as_null(): void
    {
        $parentId = $this->category('parent', null);
        $childId = $this->category('child', $parentId);
        $url = "/api/catalog/admin/categories/{$childId}?storeId={$this->storeId}";
        $payload = ['name' => 'Child', 'slug' => 'child'];

        $this->patchJson($url, $payload)->assertOk()->assertJsonPath('data.parentId', $parentId);
        $this->patchJson($url, $payload + ['parentId' => null])->assertOk()->assertJsonPath('data.parentId', null);
    }

    private function category(string $slug, ?int $parentId): int
    {
        $id = Category::create(['store_id' => $this->storeId, 'parent_id' => $parentId, 'name' => $slug, 'slug' => $slug, 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $id, 'descendant_id' => $id, 'depth' => 0]);

        if ($parentId !== null) {
            CategoryClosure::query()->insert(['ancestor_id' => $parentId, 'descendant_id' => $id, 'depth' => 1]);
        }

        return $id;
    }
}
