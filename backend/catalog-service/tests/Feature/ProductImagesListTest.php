<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class ProductImagesListTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        $this->storeId = $this->actAsAdminOfNewStore();
    }

    #[Test]
    public function existing_images_can_be_listed_with_their_ids_and_deleted(): void
    {
        $productId = $this->createProduct($this->storeId);
        $first = $this->upload($productId);
        $second = $this->upload($productId);

        $this->getJson($this->url($productId))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $first)
            ->assertJsonPath('data.1.id', $second)
            ->assertJsonStructure(['data' => [['id', 'productId', 'url', 'position']]]);

        $this->deleteJson($this->url($productId, "/{$first}"))->assertStatus(204);

        $this->getJson($this->url($productId))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $second);
    }

    #[Test]
    public function a_new_image_goes_after_the_last_one_even_when_an_earlier_one_was_deleted(): void
    {
        $productId = $this->createProduct($this->storeId);
        $first = $this->upload($productId);
        $this->upload($productId);

        $this->deleteJson($this->url($productId, "/{$first}"))->assertStatus(204);
        $this->upload($productId);

        $this->getJson($this->url($productId))
            ->assertOk()
            ->assertJsonPath('data.0.position', 1)
            ->assertJsonPath('data.1.position', 2);
    }

    #[Test]
    public function images_of_a_missing_or_foreign_product_are_not_visible(): void
    {
        $foreign = $this->createProduct($this->createStore());

        foreach ([999999, $foreign] as $productId) {
            $this->getJson($this->url($productId))
                ->assertStatus(404)
                ->assertExactJson(['error' => 'Product not found.']);
        }
    }

    private function createProduct(int $storeId): int
    {
        $suffix = bin2hex(random_bytes(4));
        $category = Category::create(['store_id' => $storeId, 'parent_id' => null, 'name' => 'C', 'slug' => "c-{$suffix}", 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $category, 'descendant_id' => $category, 'depth' => 0]);

        return Product::create(['store_id' => $storeId, 'category_id' => $category, 'sku' => "S-{$suffix}", 'slug' => "s-{$suffix}", 'name' => 'P', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'active'])->id;
    }

    private function upload(int $productId): int
    {
        return $this->postJson($this->url($productId), ['image' => UploadedFile::fake()->create('photo.png', 1, 'image/png')])
            ->assertStatus(201)
            ->json('data.id');
    }

    private function url(int $productId, string $path = ''): string
    {
        return "/api/catalog/admin/products/{$productId}/images{$path}?storeId={$this->storeId}";
    }
}
