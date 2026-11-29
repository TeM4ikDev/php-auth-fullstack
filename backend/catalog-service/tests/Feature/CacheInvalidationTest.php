<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class CacheInvalidationTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    #[Test]
    public function renaming_an_attribute_refreshes_the_cached_filters(): void
    {
        $storeId = $this->actAsAdminOfNewStore();
        $categoryId = Category::create(['store_id' => $storeId, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $categoryId, 'descendant_id' => $categoryId, 'depth' => 0]);
        $attributeId = Attribute::create(['store_id' => $storeId, 'code' => 'brand', 'name' => 'Brand', 'type' => 'string'])->id;
        $product = Product::create(['store_id' => $storeId, 'category_id' => $categoryId, 'sku' => 'S-1', 'slug' => 's-1', 'name' => 'P', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'active']);
        $product->attributeValues()->create(['attribute_id' => $attributeId, 'value_string' => 'Acme']);
        $filters = "/api/catalog/filters?storeId={$storeId}";

        $this->getJson($filters)->assertJsonPath('data.0.name', 'Brand');

        $this->patchJson("/api/catalog/admin/attributes/{$attributeId}?storeId={$storeId}", ['name' => 'Maker'])->assertOk();

        $this->getJson($filters)->assertJsonPath('data.0.name', 'Maker');
    }
}
