<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\CategoryClosure;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class ProductErrorsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private const MISSING_ID = 999999;

    private int $storeId;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = $this->actAsAdminOfNewStore();
        $this->categoryId = Category::create(['store_id' => $this->storeId, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $this->categoryId, 'descendant_id' => $this->categoryId, 'depth' => 0]);
    }

    #[Test]
    public function creating_checks_the_category_sku_and_slug(): void
    {
        $this->postJson($this->url(), $this->payload(['categoryId' => self::MISSING_ID]))
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Category not found.']);

        $this->postJson($this->url(), $this->payload())->assertStatus(201);

        $this->postJson($this->url(), $this->payload(['slug' => 'other']))
            ->assertStatus(409)
            ->assertExactJson(['error' => 'SKU "SKU-1" is already taken in this store.']);

        $this->postJson($this->url(), $this->payload(['sku' => 'SKU-2']))
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Product slug "phone" is already taken in this store.']);
    }

    #[Test]
    public function attribute_values_are_validated_and_a_failed_create_leaves_nothing(): void
    {
        $attribute = Attribute::create(['store_id' => $this->storeId, 'code' => 'weight', 'name' => 'Weight', 'type' => 'number'])->id;
        CategoryAttribute::create(['category_id' => $this->categoryId, 'attribute_id' => $attribute, 'is_required' => true, 'position' => 0]);

        $this->postJson($this->url(), $this->payload())
            ->assertStatus(422)
            ->assertExactJson(['error' => 'Attribute "weight" is required.']);

        $this->postJson($this->url(), $this->payload(['attributeValues' => ['weight' => 'heavy']]))
            ->assertStatus(422)
            ->assertExactJson(['error' => 'Attribute "weight" expects a number.']);

        self::assertSame(0, Product::query()->where('store_id', $this->storeId)->count());
    }

    #[Test]
    public function a_missing_product_is_not_found_everywhere(): void
    {
        Storage::fake('media');
        $missing = '/'.self::MISSING_ID;
        $notFound = ['error' => 'Product not found.'];

        $this->patchJson($this->url($missing), ['name' => 'X', 'priceMinor' => 1, 'status' => 'active'])->assertStatus(404)->assertExactJson($notFound);
        $this->deleteJson($this->url($missing))->assertStatus(404)->assertExactJson($notFound);
        $this->getJson($this->url("{$missing}/stock"))->assertStatus(404)->assertExactJson($notFound);
        $this->putJson($this->url("{$missing}/stock"), ['quantity' => 1])->assertStatus(404)->assertExactJson($notFound);
        $this->postJson($this->url("{$missing}/images"), ['image' => UploadedFile::fake()->create('a.png', 1, 'image/png')])->assertStatus(404)->assertExactJson($notFound);
        $this->deleteJson($this->url("{$missing}/images/1"))->assertStatus(404)->assertExactJson($notFound);
        $this->getJson("/api/catalog/products/no-such-product?storeId={$this->storeId}")->assertStatus(404)->assertExactJson($notFound);
    }

    #[Test]
    public function a_missing_image_is_not_found(): void
    {
        $id = $this->postJson($this->url(), $this->payload())->assertStatus(201)->json('data.id');

        $this->deleteJson($this->url("/{$id}/images/".self::MISSING_ID))
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Product image not found.']);
    }

    #[Test]
    public function an_existing_product_has_zero_stock_and_is_public(): void
    {
        $id = $this->postJson($this->url(), $this->payload())->assertStatus(201)->json('data.id');

        $this->getJson($this->url("/{$id}/stock"))->assertOk()->assertJsonPath('data.available', 0);
        $this->getJson("/api/catalog/products/phone?storeId={$this->storeId}")->assertOk()->assertJsonPath('data.id', $id);
    }

    private function payload(array $override = []): array
    {
        return $override + ['categoryId' => $this->categoryId, 'sku' => 'SKU-1', 'slug' => 'phone', 'name' => 'Phone', 'priceMinor' => 100, 'currency' => 'USD'];
    }

    private function url(string $path = ''): string
    {
        return "/api/catalog/admin/products{$path}?storeId={$this->storeId}";
    }
}
