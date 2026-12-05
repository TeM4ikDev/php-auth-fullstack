<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Dto\Stock\OrderItemDto;
use App\Dto\Stock\SetStockDto;
use App\Exceptions\ReservationNotFoundException;
use App\Exceptions\StockBelowReservedException;
use App\Models\Category;
use App\Models\OutboxEvent;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockReservation;
use App\Models\Store;
use App\Services\Cache\CatalogCache;
use App\Services\Stock\CommitStockService;
use App\Services\Stock\ReleaseExpiredReservationsService;
use App\Services\Stock\ReserveStockService;
use App\Services\Stock\SetStockService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\RealDatabaseTestCase;

final class ReservationLifecycleTest extends RealDatabaseTestCase
{
    private int $storeId;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = Store::create(['name' => 'Store', 'slug' => 'life-'.bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
        $categoryId = Category::create(['store_id' => $this->storeId, 'parent_id' => null, 'name' => 'C', 'slug' => 'c', 'position' => 0])->id;
        $this->productId = Product::create(['store_id' => $this->storeId, 'category_id' => $categoryId, 'sku' => 'S-1', 'slug' => 's-1', 'name' => 'P', 'price_minor' => 1, 'currency' => 'USD', 'status' => 'active'])->id;
        Stock::create(['product_id' => $this->productId, 'store_id' => $this->storeId, 'quantity' => 10, 'reserved' => 0]);
    }

    #[Test]
    public function a_paid_order_takes_its_reservation_out_of_stock(): void
    {
        $this->reserve('order-1', 3);

        $this->app->make(CommitStockService::class)->execute('order-1');

        $this->assertStock(quantity: 7, reserved: 0);
        self::assertSame('committed', StockReservation::query()->where('order_id', 'order-1')->sole()->status);
    }

    #[Test]
    public function committing_the_same_order_again_changes_nothing(): void
    {
        $this->reserve('order-1', 3);
        $commit = $this->app->make(CommitStockService::class);

        $commit->execute('order-1');
        $events = OutboxEvent::query()->count();
        $commit->execute('order-1');

        $this->assertStock(quantity: 7, reserved: 0);
        self::assertSame($events, OutboxEvent::query()->count());
    }

    #[Test]
    public function a_payment_without_a_reservation_is_reported(): void
    {
        $this->expectException(ReservationNotFoundException::class);

        $this->app->make(CommitStockService::class)->execute('unknown-order');
    }

    #[Test]
    public function a_payment_that_arrives_after_the_reservation_expired_still_takes_the_goods(): void
    {
        $this->reserve('order-1', 3);
        $this->expire('order-1');

        $this->app->make(CommitStockService::class)->execute('order-1');

        $this->assertStock(quantity: 7, reserved: 0);
        self::assertSame('committed', StockReservation::query()->where('order_id', 'order-1')->sole()->status);
    }

    #[Test]
    public function a_late_payment_for_goods_that_are_gone_is_reported_to_the_order(): void
    {
        $this->reserve('order-1', 8);
        $this->expire('order-1');
        $this->reserve('order-2', 5);

        $this->app->make(CommitStockService::class)->execute('order-1');

        $this->assertStock(quantity: 10, reserved: 5);
        self::assertSame(1, OutboxEvent::query()->where('routing_key', 'stock.commit_failed')->count());
    }

    private function expire(string $orderId): void
    {
        StockReservation::query()->where('order_id', $orderId)->update(['expires_at' => now()->subMinute()]);
        $this->app->make(ReleaseExpiredReservationsService::class)->execute();
    }

    #[Test]
    public function the_quantity_cannot_drop_below_what_is_reserved(): void
    {
        $this->reserve('order-1', 4);

        $this->expectException(StockBelowReservedException::class);

        $this->app->make(SetStockService::class)->execute(new SetStockDto($this->storeId, $this->productId, 3));
    }

    #[Test]
    public function cached_products_are_dropped_only_after_the_outer_transaction_commits(): void
    {
        $cache = $this->app->make(CatalogCache::class);
        $cache->products($this->storeId)->put('probe', 'cached', 60);

        DB::transaction(function () use ($cache): void {
            $this->reserve('order-1', 1);

            self::assertSame('cached', $cache->products($this->storeId)->get('probe'));
        });

        self::assertNull($cache->products($this->storeId)->get('probe'));
    }

    private function reserve(string $orderId, int $quantity): void
    {
        $this->app->make(ReserveStockService::class)->execute($orderId, $this->storeId, [new OrderItemDto($this->productId, $quantity)]);
    }

    private function assertStock(int $quantity, int $reserved): void
    {
        $stock = Stock::query()->where('product_id', $this->productId)->sole();

        self::assertSame([$quantity, $reserved], [$stock->quantity, $stock->reserved]);
    }
}
