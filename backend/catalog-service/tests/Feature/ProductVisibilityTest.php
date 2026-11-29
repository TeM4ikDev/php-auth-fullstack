<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class ProductVisibilityTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    #[Test]
    public function a_draft_is_hidden_from_the_public_but_readable_by_the_admin(): void
    {
        $storeId = $this->actAsAdminOfNewStore();
        $categoryId = Category::create(['store_id' => $storeId, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $categoryId, 'descendant_id' => $categoryId, 'depth' => 0]);
        $productId = Product::create(['store_id' => $storeId, 'category_id' => $categoryId, 'sku' => 'S-1', 'slug' => 'draft-one', 'name' => 'P', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'draft'])->id;

        foreach ([(string) $productId, 'draft-one'] as $idOrSlug) {
            $this->getJson("/api/catalog/products/{$idOrSlug}?storeId={$storeId}")
                ->assertStatus(404)
                ->assertExactJson(['error' => 'Product not found.']);
        }

        $this->getJson("/api/catalog/admin/products/{$productId}?storeId={$storeId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');
    }
}
