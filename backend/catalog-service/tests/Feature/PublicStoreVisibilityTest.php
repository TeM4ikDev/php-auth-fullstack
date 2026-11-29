<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Store;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class PublicStoreVisibilityTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    #[Test]
    public function a_disabled_store_disappears_from_every_public_endpoint(): void
    {
        $storeId = $this->createStore();
        $urls = [
            "/api/catalog/products?storeId={$storeId}",
            "/api/catalog/categories?storeId={$storeId}",
            "/api/catalog/filters?storeId={$storeId}",
        ];

        foreach ($urls as $url) {
            $this->getJson($url)->assertOk();
        }

        Store::query()->whereKey($storeId)->update(['status' => 'inactive']);

        foreach ([...$urls, "/api/catalog/products/1?storeId={$storeId}"] as $url) {
            $this->getJson($url)->assertStatus(404)->assertExactJson(['error' => 'Store not found.']);
        }
    }
}
