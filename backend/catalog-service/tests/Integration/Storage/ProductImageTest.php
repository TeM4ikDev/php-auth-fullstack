<?php

declare(strict_types=1);

namespace Tests\Integration\Storage;

use App\Application\Service\DeleteProductImage;
use App\Application\Service\UploadProductImage;
use App\Domain\Entity;
use App\Infrastructure\Repository\CriteriaCompiler;
use App\Infrastructure\Repository\QueryBuilderCatalogRepository;
use App\Infrastructure\Storage\MediaStorage;
use Aws\S3\S3Client;
use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem as Flysystem;
use PHPUnit\Framework\Attributes\Test;
use Tests\Integration\DatabaseTestCase;

final class ProductImageTest extends DatabaseTestCase
{
    private const BUCKET = 'catalog-media';

    private QueryBuilderCatalogRepository $repository;

    private MediaStorage $storage;

    private S3Client $client;

    private UploadProductImage $upload;

    private DeleteProductImage $delete;

    private int $productId;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        [$host, $port] = self::parseHostPort(self::minioEndpoint(), 9000);
        self::skipUnlessReachable($host, $port, 'MinIO/S3');

        $this->repository = new QueryBuilderCatalogRepository($this->connection, new CriteriaCompiler());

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

        $adapter = new AwsS3V3Adapter($this->client, self::BUCKET);
        $disk = new FilesystemAdapter(new Flysystem($adapter), $adapter);
        $this->storage = new MediaStorage($disk);

        $this->upload = new UploadProductImage($this->repository, $this->storage);
        $this->delete = new DeleteProductImage($this->repository, $this->storage);

        $now = date('Y-m-d H:i:s');
        $this->storeId = $this->repository->insert(Entity::Store, [
            'name' => 'Image Test Store', 'slug' => 'image-test-' . bin2hex(random_bytes(4)),
            'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $categoryId = $this->repository->insert(Entity::Category, [
            'store_id' => $this->storeId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)),
            'position' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = $this->repository->insert(Entity::Product, [
            'store_id' => $this->storeId, 'category_id' => $categoryId, 'sku' => 'SKU-' . bin2hex(random_bytes(4)),
            'slug' => 'prod-' . bin2hex(random_bytes(4)), 'name' => 'Product', 'description' => null,
            'price_minor' => 100, 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    #[Test]
    public function it_uploads_a_product_image_and_the_object_exists_in_the_bucket(): void
    {
        $image = $this->upload->handle($this->storeId, $this->productId, 'photo.jpg', 'jpg', 'image/jpeg', 'fake-jpeg-bytes');

        self::assertNotNull($this->repository->find(Entity::ProductImage, $image->id));
        self::assertStringStartsWith('/media/products/' . $this->productId . '/', $image->url);

        $objectKey = substr($image->url, strlen('/media/'));
        self::assertTrue($this->client->doesObjectExist(self::BUCKET, $objectKey));
    }

    #[Test]
    public function it_deletes_a_product_image_from_both_storage_and_the_database(): void
    {
        $image = $this->upload->handle($this->storeId, $this->productId, 'photo.jpg', 'jpg', 'image/jpeg', 'fake-jpeg-bytes');
        $objectKey = substr($image->url, strlen('/media/'));

        $this->delete->handle($this->storeId, $this->productId, $image->id);

        self::assertNull($this->repository->find(Entity::ProductImage, $image->id));
        self::assertFalse($this->client->doesObjectExist(self::BUCKET, $objectKey));
    }

    #[Test]
    public function position_increments_for_successive_images_on_the_same_product(): void
    {
        $first = $this->upload->handle($this->storeId, $this->productId, 'a.jpg', 'jpg', 'image/jpeg', 'aaa');
        $second = $this->upload->handle($this->storeId, $this->productId, 'b.jpg', 'jpg', 'image/jpeg', 'bbb');

        self::assertSame(0, $first->position);
        self::assertSame(1, $second->position);
    }
}
