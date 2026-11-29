<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Store;
use PHPUnit\Framework\Attributes\Test;
use Tests\RealDatabaseTestCase;

final class PublicCatalogFiltersTest extends RealDatabaseTestCase
{
    private int $storeId;

    private int $categoryId;

    private int $brandId;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = bin2hex(random_bytes(4));
        $this->storeId = Store::create(['name' => 'Store', 'slug' => "store-{$suffix}", 'currency' => 'USD', 'status' => 'active'])->id;
        $this->categoryId = Category::create(['store_id' => $this->storeId, 'parent_id' => null, 'name' => 'Cat', 'slug' => "cat-{$suffix}", 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $this->categoryId, 'descendant_id' => $this->categoryId, 'depth' => 0]);
        $this->brandId = Attribute::create(['store_id' => $this->storeId, 'code' => 'brand', 'name' => 'Brand', 'type' => 'string'])->id;

        $this->seedProduct('Alpha phone', 300, 'Acme', quantity: 5);
        $this->seedProduct('Beta phone', 100, 'Bolt', quantity: 0);
        $this->seedProduct('Gamma 100% case', 200, 'Core', quantity: 5);
    }

    #[Test]
    public function it_returns_products_matching_any_selected_value_of_an_attribute(): void
    {
        $this->assertNames('attr[brand][]=Acme&attr[brand][]=Bolt', ['Alpha phone', 'Beta phone']);
    }

    #[Test]
    public function it_still_accepts_a_single_attribute_value(): void
    {
        $this->assertNames('attr[brand]=Core', ['Gamma 100% case']);
    }

    #[Test]
    public function it_returns_nothing_for_an_unknown_attribute(): void
    {
        $this->assertNames('attr[color][]=Red', []);
    }

    #[Test]
    public function it_searches_by_name_and_treats_wildcards_literally(): void
    {
        $this->assertNames('search=PHONE', ['Alpha phone', 'Beta phone']);
        $this->assertNames('search='.urlencode('100%'), ['Gamma 100% case']);
        $this->assertNames('search=_', []);
    }

    #[Test]
    public function it_sorts_by_price_and_combines_filters(): void
    {
        $this->assertNames('sort=price_asc', ['Beta phone', 'Gamma 100% case', 'Alpha phone']);
        $this->assertNames('sort=price_desc&inStock=1', ['Alpha phone', 'Gamma 100% case']);
        $this->assertNames('inStock=0', ['Beta phone']);
    }

    #[Test]
    public function it_accepts_a_list_of_categories(): void
    {
        $this->getJson("/api/catalog/products?storeId={$this->storeId}&categoryIds[]={$this->categoryId}&categoryIds[]=999999")
            ->assertOk()
            ->assertJsonPath('total', $this->getJson("/api/catalog/products?storeId={$this->storeId}")->json('total'));

        $this->getJson("/api/catalog/products?storeId={$this->storeId}&categoryIds[]=999999")
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    #[Test]
    public function it_rejects_an_unknown_sort(): void
    {
        $this->getJson("/api/catalog/products?storeId={$this->storeId}&sort=random")->assertStatus(422);
    }

    #[Test]
    public function it_lists_attribute_values_with_product_counts(): void
    {
        $this->seedProduct('Delta phone', 400, 'Acme', quantity: 1);

        $this->getJson("/api/catalog/filters?storeId={$this->storeId}&categoryIds[]={$this->categoryId}")
            ->assertOk()
            ->assertExactJson(['data' => [[
                'code' => 'brand',
                'name' => 'Brand',
                'values' => [
                    ['value' => 'Acme', 'count' => 2],
                    ['value' => 'Bolt', 'count' => 1],
                    ['value' => 'Core', 'count' => 1],
                ],
            ]]]);
    }

    private function assertNames(string $query, array $expected): void
    {
        $response = $this->getJson("/api/catalog/products?storeId={$this->storeId}&{$query}")->assertOk();

        self::assertSame($expected, array_column($response->json('data'), 'name'));
    }

    private function seedProduct(string $name, int $priceMinor, string $brand, int $quantity): void
    {
        $suffix = bin2hex(random_bytes(4));
        $product = Product::create([
            'store_id' => $this->storeId,
            'category_id' => $this->categoryId,
            'sku' => "SKU-{$suffix}",
            'slug' => "slug-{$suffix}",
            'name' => $name,
            'price_minor' => $priceMinor,
            'currency' => 'USD',
            'status' => 'active',
        ]);

        $product->attributeValues()->create(['attribute_id' => $this->brandId, 'value_string' => $brand]);
        Stock::create(['product_id' => $product->id, 'store_id' => $this->storeId, 'quantity' => $quantity, 'reserved' => 0]);
    }
}
