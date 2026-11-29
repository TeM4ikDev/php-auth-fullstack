<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class StoreErrorsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private const MISSING_ID = 999999;

    private const UPDATE = ['name' => 'Renamed', 'status' => 'active'];

    #[Test]
    public function a_taken_slug_is_a_conflict(): void
    {
        $this->actAsSuperadmin();
        $payload = ['name' => 'Shop', 'slug' => 'shop-taken', 'currency' => 'USD'];
        $this->postJson('/api/catalog/admin/stores', $payload)->assertStatus(201);

        $this->postJson('/api/catalog/admin/stores', $payload)
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Store slug "shop-taken" is already taken.']);
    }

    #[Test]
    public function a_missing_store_is_not_found(): void
    {
        $this->actAsSuperadmin();

        $this->patchJson('/api/catalog/admin/stores/'.self::MISSING_ID, self::UPDATE)
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Store not found.']);

        $this->deleteJson('/api/catalog/admin/stores/'.self::MISSING_ID)
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Store not found.']);
    }

    #[Test]
    public function a_store_admin_updates_only_their_own_store_and_cannot_delete(): void
    {
        $own = $this->actAsAdminOfNewStore();
        $foreign = $this->createStore();

        $this->patchJson("/api/catalog/admin/stores/{$own}", self::UPDATE)->assertOk()->assertJsonPath('data.name', 'Renamed');
        $this->patchJson("/api/catalog/admin/stores/{$foreign}", self::UPDATE)
            ->assertStatus(403)
            ->assertExactJson(['error' => 'Insufficient permissions.']);
        $this->deleteJson("/api/catalog/admin/stores/{$own}")
            ->assertStatus(403)
            ->assertExactJson(['error' => 'Only a superadmin can delete stores.']);
    }

    #[Test]
    public function an_empty_store_can_be_deleted(): void
    {
        $this->actAsSuperadmin();
        $store = $this->createStore();

        $this->deleteJson("/api/catalog/admin/stores/{$store}")->assertStatus(204);

        self::assertNull(Store::query()->find($store));
    }

    #[Test]
    public function deleting_a_store_removes_the_photos_of_its_deleted_products(): void
    {
        Storage::fake('media');
        $this->actAsSuperadmin();
        $store = $this->createStore();
        $category = Category::create(['store_id' => $store, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        $product = Product::create(['store_id' => $store, 'category_id' => $category, 'sku' => 'S-1', 'slug' => 's-1', 'name' => 'P', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'active']);
        ProductImage::create(['product_id' => $product->id, 'object_key' => 'products/old.png', 'original_name' => 'old.png', 'mime' => 'image/png', 'size_bytes' => 1, 'position' => 0]);
        Storage::disk('media')->put('products/old.png', 'x');
        $product->delete();

        $this->deleteJson("/api/catalog/admin/stores/{$store}")->assertStatus(204);

        Storage::disk('media')->assertMissing('products/old.png');
    }

    #[Test]
    public function a_store_with_products_cannot_be_deleted(): void
    {
        $this->actAsSuperadmin();
        $store = $this->createStore();
        $category = Category::create(['store_id' => $store, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $category, 'descendant_id' => $category, 'depth' => 0]);
        Product::create(['store_id' => $store, 'category_id' => $category, 'sku' => 'S-1', 'slug' => 's-1', 'name' => 'P', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'active']);

        $this->deleteJson("/api/catalog/admin/stores/{$store}")
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Store still has products and cannot be deleted.']);

        self::assertSame(1, Product::query()->where('store_id', $store)->count());

        Product::query()->where('store_id', $store)->firstOrFail()->delete();

        $this->deleteJson("/api/catalog/admin/stores/{$store}")->assertStatus(204);
    }
}
