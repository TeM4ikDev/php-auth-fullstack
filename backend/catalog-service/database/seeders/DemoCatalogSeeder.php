<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Dto\Category\CategoryDto;
use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\Product;
use App\Models\Store;
use App\Services\Category\CreateCategoryService;
use Database\Factories\ProductFactory;
use Database\Factories\StoreFactory;
use Database\Seeders\Demo\DemoProduct;
use Database\Seeders\Demo\DemoProductSource;
use Database\Seeders\Demo\DemoVariants;
use Database\Seeders\Demo\DemoVariantSet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DemoCatalogSeeder extends Seeder
{
    public const STORE_SLUG = 'demo-store';

    private const TYPE_NUMBER = 'number';

    private const TYPE_STRING = 'string';

    private const CATEGORY_TREE = [
        'electronics' => ['name' => 'Electronics', 'children' => [
            'smartphones' => 'Smartphones',
            'laptops' => 'Laptops',
            'tablets' => 'Tablets',
            'mobile-accessories' => 'Accessories',
        ]],
        'men' => ['name' => 'Men', 'children' => [
            'mens-shirts' => 'Shirts',
            'mens-shoes' => 'Shoes',
            'mens-watches' => 'Watches',
        ]],
        'women' => ['name' => 'Women', 'children' => [
            'womens-dresses' => 'Dresses',
            'tops' => 'Tops',
            'womens-shoes' => 'Shoes',
            'womens-bags' => 'Bags',
            'womens-watches' => 'Watches',
            'womens-jewellery' => 'Jewellery',
        ]],
        'beauty-care' => ['name' => 'Beauty', 'children' => [
            'beauty' => 'Makeup',
            'skin-care' => 'Skin care',
            'fragrances' => 'Fragrances',
        ]],
        'home-living' => ['name' => 'Home', 'children' => [
            'furniture' => 'Furniture',
            'home-decoration' => 'Decoration',
            'kitchen-accessories' => 'Kitchen',
        ]],
        'food' => ['name' => 'Food', 'children' => [
            'groceries' => 'Groceries',
        ]],
        'sports' => ['name' => 'Sports', 'children' => [
            'sports-accessories' => 'Equipment',
            'sunglasses' => 'Sunglasses',
        ]],
        'vehicles' => ['name' => 'Vehicles', 'children' => [
            'vehicle' => 'Cars',
            'motorcycle' => 'Motorcycles',
        ]],
    ];

    private const ATTRIBUTES = [
        'brand' => ['name' => 'Brand', 'type' => self::TYPE_STRING],
        'rating' => ['name' => 'Rating', 'type' => self::TYPE_NUMBER],
        'weight' => ['name' => 'Weight', 'type' => self::TYPE_NUMBER],
        'dimensions' => ['name' => 'Dimensions', 'type' => self::TYPE_STRING],
        'warranty' => ['name' => 'Warranty', 'type' => self::TYPE_STRING],
        'shipping' => ['name' => 'Shipping', 'type' => self::TYPE_STRING],
        'returns' => ['name' => 'Returns', 'type' => self::TYPE_STRING],
    ];

    public function run(CreateCategoryService $createCategory, DemoProductSource $source, DemoVariants $variants): void
    {
        DB::transaction(function () use ($createCategory, $source, $variants): void {
            $store = $this->resolveStore();
            $categories = $this->resolveCategories($store, $createCategory);
            $attributes = $this->resolveAttributes($store, $variants);
            $this->linkAttributes($categories, $attributes, $variants);
            $this->createMissingProducts($categories, $attributes, $source->products());
        });
    }

    private function resolveStore(): Store
    {
        return Store::query()->where('slug', self::STORE_SLUG)->first()
            ?? StoreFactory::new()->create(['name' => 'Demo Store', 'slug' => self::STORE_SLUG]);
    }

    private function resolveCategories(Store $store, CreateCategoryService $createCategory): Collection
    {
        $leaves = collect();
        $rootPosition = 0;

        foreach (self::CATEGORY_TREE as $rootSlug => $root) {
            $rootDto = new CategoryDto(storeId: $store->id, name: $root['name'], slug: $rootSlug, position: $rootPosition++);
            $parent = $this->resolveCategory($store, $rootDto, $createCategory);
            $position = 0;

            foreach ($root['children'] as $slug => $name) {
                $dto = new CategoryDto(storeId: $store->id, parentId: $parent->id, name: $name, slug: $slug, position: $position++);
                $leaves->put($slug, $this->resolveCategory($store, $dto, $createCategory));
            }
        }

        return $leaves;
    }

    private function resolveCategory(Store $store, CategoryDto $dto, CreateCategoryService $createCategory): Category
    {
        return Category::query()->where('store_id', $store->id)->where('slug', $dto->slug)->first()
            ?? Category::query()->findOrFail($createCategory->execute($dto)->id);
    }

    private function resolveAttributes(Store $store, DemoVariants $variants): Collection
    {
        $variantAttributes = $variants->sets()->mapWithKeys(
            static fn (DemoVariantSet $set) => [$set->code => ['name' => $set->name, 'type' => self::TYPE_STRING]],
        );

        return collect(self::ATTRIBUTES)->merge($variantAttributes)->map(
            static fn (array $definition, string $code) => $store->attributes()->firstOrCreate(['code' => $code], $definition),
        );
    }

    private function linkAttributes(Collection $categories, Collection $attributes, DemoVariants $variants): void
    {
        foreach ($categories as $slug => $category) {
            $codes = [...array_keys(self::ATTRIBUTES), $variants->setFor($slug)->code];

            foreach ($attributes->only($codes)->values() as $position => $attribute) {
                CategoryAttribute::query()->firstOrCreate(
                    ['category_id' => $category->id, 'attribute_id' => $attribute->id],
                    ['is_required' => false, 'position' => $position],
                );
            }
        }
    }

    private function createMissingProducts(Collection $categories, Collection $attributes, Collection $products): void
    {
        $existing = Product::withTrashed()->whereIn('sku', $products->pluck('sku'))->pluck('sku')->flip();

        foreach ($products as $demo) {
            if ($existing->has($demo->sku)) {
                continue;
            }

            $product = $this->createProduct($categories->get($demo->category), $demo);
            $this->fillAttributes($product, $attributes, $demo);
        }
    }

    private function createProduct(Category $category, DemoProduct $demo): Product
    {
        $product = ProductFactory::new()->create([
            'store_id' => $category->store_id,
            'category_id' => $category->id,
            'sku' => $demo->sku,
            'slug' => Str::slug("{$demo->name} {$demo->sku}"),
            'name' => $demo->name,
            'description' => $demo->description,
            'price_minor' => $demo->priceMinor,
        ]);

        $product->stock()->create([
            'store_id' => $category->store_id,
            'quantity' => $demo->quantity,
            'reserved' => 0,
        ]);

        return $product;
    }

    private function fillAttributes(Product $product, Collection $attributes, DemoProduct $demo): void
    {
        foreach ($demo->attributes as $code => $value) {
            $attribute = $attributes->get($code);
            $column = $attribute->type === self::TYPE_NUMBER ? 'value_number' : 'value_string';

            $product->attributeValues()->create(['attribute_id' => $attribute->id, $column => $value]);
        }
    }
}
