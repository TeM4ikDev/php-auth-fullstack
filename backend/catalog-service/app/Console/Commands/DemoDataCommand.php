<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Один стор, дерево категорий, атрибуты и 20 товаров с остатками — для ручной проверки
 * витрины/админки. Не использует репозиторий из этапа 4 (его ещё нет на момент написания
 * этой команды) — работает напрямую через Query Builder, как любой разовый сид-скрипт.
 */
final class DemoDataCommand extends Command
{
    protected $signature = 'catalog:demo-data';

    protected $description = 'Наполнить БД демо-данными: стор, категории, атрибуты, 20 товаров, остатки';

    private const PRODUCTS_PER_CATEGORY = [
        'phones' => ['iPhone 15', 'Galaxy S24', 'Pixel 9', 'Xperia 5', 'Nothing Phone 2'],
        'laptops' => ['MacBook Air', 'ThinkPad X1', 'XPS 13', 'ZenBook 14', 'Surface Laptop'],
        'men' => ['Classic Hoodie', 'Slim Jeans', 'Linen Shirt', 'Bomber Jacket', 'Chino Pants'],
        'women' => ['Summer Dress', 'Knit Sweater', 'Wide Trousers', 'Trench Coat', 'Silk Blouse'],
    ];

    public function handle(): int
    {
        if (DB::table('stores')->where('slug', 'demo-store')->exists()) {
            $this->info('Demo data already present — skipping.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            $storeId = $this->createStore();
            $categoryIds = $this->createCategories($storeId);
            $attributeIds = $this->createAttributes($storeId);
            $this->linkAttributesToCategories($categoryIds, $attributeIds);
            $this->createProducts($storeId, $categoryIds, $attributeIds);
        });

        $this->info('Demo data created: 1 store, 6 categories, 3 attributes, 20 products with stock.');

        return self::SUCCESS;
    }

    private function createStore(): int
    {
        return DB::table('stores')->insertGetId([
            'name' => 'Demo Store',
            'slug' => 'demo-store',
            'currency' => 'USD',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @return array<string, int> slug => id, для электроники/одежды и их листовых категорий */
    private function createCategories(int $storeId): array
    {
        $tree = [
            'electronics' => ['Electronics', ['phones' => 'Phones', 'laptops' => 'Laptops']],
            'clothing' => ['Clothing', ['men' => 'Men', 'women' => 'Women']],
        ];

        $ids = [];

        foreach ($tree as $rootSlug => [$rootName, $children]) {
            $rootId = DB::table('categories')->insertGetId([
                'store_id' => $storeId,
                'parent_id' => null,
                'name' => $rootName,
                'slug' => $rootSlug,
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $ids[$rootSlug] = $rootId;

            DB::table('category_closure')->insert([
                'ancestor_id' => $rootId,
                'descendant_id' => $rootId,
                'depth' => 0,
            ]);

            $position = 0;

            foreach ($children as $childSlug => $childName) {
                $childId = DB::table('categories')->insertGetId([
                    'store_id' => $storeId,
                    'parent_id' => $rootId,
                    'name' => $childName,
                    'slug' => $childSlug,
                    'position' => $position++,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $ids[$childSlug] = $childId;

                DB::table('category_closure')->insert([
                    ['ancestor_id' => $childId, 'descendant_id' => $childId, 'depth' => 0],
                    ['ancestor_id' => $rootId, 'descendant_id' => $childId, 'depth' => 1],
                ]);
            }
        }

        return $ids;
    }

    /** @return array<string, int> code => id */
    private function createAttributes(int $storeId): array
    {
        $colorId = DB::table('attributes')->insertGetId([
            'store_id' => $storeId,
            'code' => 'color',
            'name' => 'Color',
            'type' => 'enum',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['Black', 'White', 'Blue', 'Red'] as $position => $value) {
            DB::table('attribute_options')->insert([
                'attribute_id' => $colorId,
                'value' => $value,
                'position' => $position,
            ]);
        }

        $storageId = DB::table('attributes')->insertGetId([
            'store_id' => $storeId,
            'code' => 'storage_gb',
            'name' => 'Storage (GB)',
            'type' => 'number',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sizeId = DB::table('attributes')->insertGetId([
            'store_id' => $storeId,
            'code' => 'size',
            'name' => 'Size',
            'type' => 'enum',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['S', 'M', 'L', 'XL'] as $position => $value) {
            DB::table('attribute_options')->insert([
                'attribute_id' => $sizeId,
                'value' => $value,
                'position' => $position,
            ]);
        }

        return ['color' => $colorId, 'storage_gb' => $storageId, 'size' => $sizeId];
    }

    /**
     * @param array<string, int> $categoryIds
     * @param array<string, int> $attributeIds
     */
    private function linkAttributesToCategories(array $categoryIds, array $attributeIds): void
    {
        foreach (['phones', 'laptops'] as $slug) {
            DB::table('category_attributes')->insert([
                ['category_id' => $categoryIds[$slug], 'attribute_id' => $attributeIds['color'], 'is_required' => true, 'position' => 0],
                ['category_id' => $categoryIds[$slug], 'attribute_id' => $attributeIds['storage_gb'], 'is_required' => true, 'position' => 1],
            ]);
        }

        foreach (['men', 'women'] as $slug) {
            DB::table('category_attributes')->insert([
                ['category_id' => $categoryIds[$slug], 'attribute_id' => $attributeIds['size'], 'is_required' => true, 'position' => 0],
                ['category_id' => $categoryIds[$slug], 'attribute_id' => $attributeIds['color'], 'is_required' => false, 'position' => 1],
            ]);
        }
    }

    /**
     * @param array<string, int> $categoryIds
     * @param array<string, int> $attributeIds
     */
    private function createProducts(int $storeId, array $categoryIds, array $attributeIds): void
    {
        $colorOptions = DB::table('attribute_options')->where('attribute_id', $attributeIds['color'])->pluck('id', 'value');
        $sizeOptions = DB::table('attribute_options')->where('attribute_id', $attributeIds['size'])->pluck('id', 'value');
        $colorValues = $colorOptions->keys()->values();
        $sizeValues = $sizeOptions->keys()->values();

        $priceMinor = 2_999_00;

        foreach (self::PRODUCTS_PER_CATEGORY as $categorySlug => $names) {
            foreach ($names as $index => $name) {
                $slug = $categorySlug . '-' . ($index + 1) . '-' . str($name)->slug();
                $sku = strtoupper(substr($categorySlug, 0, 3)) . '-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

                $productId = DB::table('products')->insertGetId([
                    'store_id' => $storeId,
                    'category_id' => $categoryIds[$categorySlug],
                    'sku' => $sku,
                    'slug' => $slug,
                    'name' => $name,
                    'description' => "{$name} — демо-товар для проверки каталога.",
                    'price_minor' => $priceMinor + $index * 500,
                    'currency' => 'USD',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $color = $colorValues[$index % $colorValues->count()];

                DB::table('product_attribute_values')->insert([
                    'product_id' => $productId,
                    'attribute_id' => $attributeIds['color'],
                    'option_id' => $colorOptions[$color],
                ]);

                if (in_array($categorySlug, ['phones', 'laptops'], true)) {
                    DB::table('product_attribute_values')->insert([
                        'product_id' => $productId,
                        'attribute_id' => $attributeIds['storage_gb'],
                        'value_number' => [64, 128, 256, 512, 1024][$index % 5],
                    ]);
                } else {
                    $size = $sizeValues[$index % $sizeValues->count()];

                    DB::table('product_attribute_values')->insert([
                        'product_id' => $productId,
                        'attribute_id' => $attributeIds['size'],
                        'option_id' => $sizeOptions[$size],
                    ]);
                }

                DB::table('stock')->insert([
                    'product_id' => $productId,
                    'store_id' => $storeId,
                    'quantity' => 10 + $index * 5,
                    'reserved' => 0,
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
