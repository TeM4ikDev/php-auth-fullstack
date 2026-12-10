<?php

declare(strict_types=1);

namespace Tests\Integration\Storage;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Services\Media\ProductImageStorageInterface;
use App\Services\Product\DeleteProductImageService;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Integration\DatabaseTestCase;

final class ProductImageDeletionOrderTest extends DatabaseTestCase
{
    #[Test]
    public function the_image_row_is_gone_even_when_the_storage_cannot_delete_the_object(): void
    {
        $this->app->instance(ProductImageStorageInterface::class, new class implements ProductImageStorageInterface
        {
            public function put(string $objectKey, string $contents, string $mime): void {}

            public function delete(array $objectKeys): void
            {
                throw new RuntimeException('storage is unavailable');
            }
        });
        $store = Store::create(['name' => 'Order Store', 'slug' => 'order-'.bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active']);
        $category = Category::create(['store_id' => $store->id, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-'.bin2hex(random_bytes(4)), 'position' => 0]);
        $product = Product::create([
            'store_id' => $store->id, 'category_id' => $category->id, 'sku' => 'SKU-'.bin2hex(random_bytes(4)),
            'slug' => 'prod-'.bin2hex(random_bytes(4)), 'name' => 'Product', 'price_minor' => 100,
            'currency' => 'USD', 'status' => 'active',
        ]);
        $image = ProductImage::create([
            'product_id' => $product->id, 'object_key' => 'products/'.$product->id.'/a.jpg', 'original_name' => 'a.jpg',
            'mime' => 'image/jpeg', 'size_bytes' => 3, 'position' => 0,
        ]);

        $this->app->make(DeleteProductImageService::class)->execute($store->id, $product->id, $image->id);

        self::assertNull(ProductImage::query()->find($image->id));
    }
}
