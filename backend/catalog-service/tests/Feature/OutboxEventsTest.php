<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\OutboxEvent;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class OutboxEventsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    #[Test]
    public function product_and_stock_changes_are_written_to_the_outbox(): void
    {
        $storeId = $this->actAsAdminOfNewStore();
        $categoryId = Category::create(['store_id' => $storeId, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $categoryId, 'descendant_id' => $categoryId, 'depth' => 0]);
        $query = "?storeId={$storeId}";

        $productId = $this->postJson("/api/catalog/admin/products{$query}", [
            'categoryId' => $categoryId,
            'sku' => 'SKU-1',
            'slug' => 'phone',
            'name' => 'Phone',
            'priceMinor' => 100,
            'currency' => 'USD',
        ])->assertStatus(201)->json('data.id');

        $this->patchJson("/api/catalog/admin/products/{$productId}{$query}", [
            'name' => 'Phone 2',
            'priceMinor' => 200,
            'status' => 'active',
        ])->assertOk();

        $this->putJson("/api/catalog/admin/products/{$productId}/stock{$query}", ['quantity' => 7])->assertOk();
        $this->deleteJson("/api/catalog/admin/products/{$productId}{$query}")->assertStatus(204);

        $events = OutboxEvent::query()->orderBy('id')->get();

        self::assertSame(
            ['product.created', 'product.updated', 'stock.changed', 'product.deleted'],
            $events->pluck('routing_key')->all(),
        );
        self::assertCount(4, $events->pluck('event_id')->unique());

        $productKeys = ['attributes', 'categoryId', 'currency', 'description', 'filterableAttributes', 'id', 'images', 'name', 'priceMinor', 'sku', 'slug', 'status', 'storeId'];

        self::assertSame($productKeys, $this->sortedKeys($events[0]->payload));
        self::assertSame($productKeys, $this->sortedKeys($events[1]->payload));
        self::assertSame('Phone 2', $events[1]->payload['name']);
        self::assertSame(200, $events[1]->payload['priceMinor']);

        self::assertSame(['available', 'productId', 'quantity', 'reserved', 'storeId'], $this->sortedKeys($events[2]->payload));
        self::assertSame(7, $events[2]->payload['available']);

        self::assertSame(['id', 'storeId'], $this->sortedKeys($events[3]->payload));
        self::assertSame($productId, $events[3]->payload['id']);
    }

    private function sortedKeys(array $payload): array
    {
        $keys = array_keys($payload);
        sort($keys);

        return $keys;
    }
}
