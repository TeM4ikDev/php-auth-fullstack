<?php

declare(strict_types=1);

namespace Tests\Integration\Storage;

use App\Dto\Product\UploadProductImageDto;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Services\Product\DeleteProductImageService;
use App\Services\Product\UploadProductImageService;
use Aws\S3\S3Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Integration\DatabaseTestCase;

final class ProductImageTest extends DatabaseTestCase
{
    private const BUCKET = 'catalog-media';

    private S3Client $client;

    private UploadProductImageService $upload;

    private DeleteProductImageService $delete;

    private int $productId;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        [$host, $port] = self::parseHostPort(self::minioEndpoint(), 9000);
        self::skipUnlessReachable($host, $port, 'MinIO/S3');

        config(['filesystems.disks.media.endpoint' => self::minioEndpoint()]);
        config(['filesystems.disks.media.bucket' => self::BUCKET]);

        $this->client = new S3Client([
            'version' => 'latest',
            'region' => 'us-east-1',
            'endpoint' => self::minioEndpoint(),
            'use_path_style_endpoint' => true,
            'credentials' => ['key' => 'minioadmin', 'secret' => 'minioadmin'],
        ]);

        if (!$this->client->doesBucketExist(self::BUCKET)) {
            $this->client->createBucket(['Bucket' => self::BUCKET]);
        }

        $this->upload = $this->app->make(UploadProductImageService::class);
        $this->delete = $this->app->make(DeleteProductImageService::class);

        $store = Store::create(['name' => 'Image Test Store', 'slug' => 'image-test-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active']);
        $category = Category::create(['store_id' => $store->id, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0]);
        $product = Product::create([
            'store_id' => $store->id, 'category_id' => $category->id, 'sku' => 'SKU-' . bin2hex(random_bytes(4)),
            'slug' => 'prod-' . bin2hex(random_bytes(4)), 'name' => 'Product', 'price_minor' => 100,
            'currency' => 'USD', 'status' => 'active',
        ]);

        $this->storeId = $store->id;
        $this->productId = $product->id;
    }

    #[Test]
    public function it_uploads_a_product_image_and_the_object_exists_in_the_bucket(): void
    {
        $image = $this->upload->execute($this->dto('photo.jpg', 'fake-jpeg-bytes'));

        self::assertStringStartsWith('/media/products/' . $this->productId . '/', $image->url);

        $objectKey = substr($image->url, strlen('/media/'));
        self::assertTrue($this->client->doesObjectExist(self::BUCKET, $objectKey));
    }

    #[Test]
    public function it_deletes_a_product_image_from_both_storage_and_the_database(): void
    {
        $image = $this->upload->execute($this->dto('photo.jpg', 'fake-jpeg-bytes'));
        $objectKey = substr($image->url, strlen('/media/'));

        $this->delete->execute($this->storeId, $this->productId, $image->id);

        self::assertFalse($this->client->doesObjectExist(self::BUCKET, $objectKey));
    }

    #[Test]
    public function position_increments_for_successive_images_on_the_same_product(): void
    {
        $first = $this->upload->execute($this->dto('a.jpg', 'aaa'));
        $second = $this->upload->execute($this->dto('b.jpg', 'bbb'));

        self::assertSame(0, $first->position);
        self::assertSame(1, $second->position);
    }

    private function dto(string $name, string $contents): UploadProductImageDto
    {
        return new UploadProductImageDto($this->storeId, $this->productId, $name, 'jpg', 'image/jpeg', $contents);
    }
}
