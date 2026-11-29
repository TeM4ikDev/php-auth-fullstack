<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Dto\Stock\OrderItemDto;
use App\Dto\Stock\SetStockDto;
use App\Exceptions\OrderStoreMismatchException;
use App\Exceptions\ProductNotFoundException;
use App\Models\Category;
use App\Models\OutboxEvent;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockReservation;
use App\Models\Store;
use App\Services\Stock\ReleaseStockService;
use App\Services\Stock\ReserveStockService;
use App\Services\Stock\SetStockService;
use PHPUnit\Framework\Attributes\Test;
use Tests\RealDatabaseTestCase;

final class StockServicesTest extends RealDatabaseTestCase
{
    private ReserveStockService $reserve;

    private ReleaseStockService $release;

    private SetStockService $setStock;

    private int $storeId;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reserve = $this->app->make(ReserveStockService::class);
        $this->release = $this->app->make(ReleaseStockService::class);
        $this->setStock = $this->app->make(SetStockService::class);

        $this->storeId = Store::create(['name' => 'Store', 'slug' => 'store-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
        $this->categoryId = Category::create(['store_id' => $this->storeId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0])->id;
    }

    #[Test]
    public function it_reserves_stock_when_enough_is_available(): void
    {
        $product = $this->seedProduct();
        $this->setStockRow($product->id, quantity: 10, reserved: 0);

        $this->reserve->execute('order-1', $this->storeId, [new OrderItemDto($product->id, 3)]);

        self::assertSame(3, Stock::query()->where('product_id', $product->id)->first()->reserved);

        $reservation = StockReservation::query()->where('order_id', 'order-1')->first();
        self::assertNotNull($reservation);
        self::assertSame('reserved', $reservation->status);
        self::assertSame(3, $reservation->quantity);

        self::assertSame(1, OutboxEvent::query()->where('routing_key', 'stock.reserved')->count());
    }

    #[Test]
    public function repeated_lines_of_one_product_are_reserved_as_their_sum(): void
    {
        $product = $this->seedProduct();
        $this->setStockRow($product->id, quantity: 10, reserved: 0);

        $this->reserve->execute('order-1', $this->storeId, [new OrderItemDto($product->id, 3), new OrderItemDto($product->id, 4)]);

        self::assertSame(7, Stock::query()->where('product_id', $product->id)->first()->reserved);
        self::assertSame(7, StockReservation::query()->where('order_id', 'order-1')->sole()->quantity);
    }

    #[Test]
    public function it_does_not_reserve_anything_when_stock_is_insufficient(): void
    {
        $product = $this->seedProduct();
        $this->setStockRow($product->id, quantity: 2, reserved: 0);

        $this->reserve->execute('order-1', $this->storeId, [new OrderItemDto($product->id, 5)]);

        self::assertSame(0, Stock::query()->where('product_id', $product->id)->first()->reserved);
        self::assertNull(StockReservation::query()->where('order_id', 'order-1')->first());

        $failure = OutboxEvent::query()->where('routing_key', 'stock.reservation_failed')->first();
        self::assertNotNull($failure);
        self::assertSame('order-1', $failure->payload['orderId']);
        self::assertCount(1, $failure->payload['shortages']);
        self::assertSame($product->id, $failure->payload['shortages'][0]['productId']);
        self::assertSame(5, $failure->payload['shortages'][0]['requested']);
        self::assertSame(2, $failure->payload['shortages'][0]['available']);
    }

    #[Test]
    public function it_rejects_an_order_mixing_products_from_different_stores(): void
    {
        $productA = $this->seedProduct();
        $otherStoreId = Store::create(['name' => 'Other', 'slug' => 'store-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
        $otherCategoryId = Category::create(['store_id' => $otherStoreId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0])->id;
        $productB = $this->seedProduct(storeId: $otherStoreId, categoryId: $otherCategoryId);
        $this->setStockRow($productA->id, quantity: 10, reserved: 0, storeId: $this->storeId);
        $this->setStockRow($productB->id, quantity: 10, reserved: 0, storeId: $otherStoreId);

        $this->expectException(OrderStoreMismatchException::class);

        $this->reserve->execute('order-1', $this->storeId, [
            new OrderItemDto($productA->id, 1),
            new OrderItemDto($productB->id, 1),
        ]);
    }

    #[Test]
    public function it_reserves_multiple_items_atomically(): void
    {
        $productA = $this->seedProduct();
        $productB = $this->seedProduct();
        $this->setStockRow($productA->id, quantity: 10, reserved: 0);
        $this->setStockRow($productB->id, quantity: 10, reserved: 0);

        $this->reserve->execute('order-1', $this->storeId, [
            new OrderItemDto($productA->id, 2),
            new OrderItemDto($productB->id, 4),
        ]);

        self::assertSame(2, Stock::query()->where('product_id', $productA->id)->first()->reserved);
        self::assertSame(4, Stock::query()->where('product_id', $productB->id)->first()->reserved);
    }

    #[Test]
    public function it_releases_a_reservation_and_decrements_reserved_stock(): void
    {
        $product = $this->seedProduct();
        $this->setStockRow($product->id, quantity: 10, reserved: 3);
        StockReservation::create([
            'order_id' => 'order-1', 'product_id' => $product->id, 'store_id' => $this->storeId,
            'quantity' => 3, 'status' => 'reserved', 'expires_at' => now()->addMinutes(30),
        ]);

        $this->release->execute('order-1');

        self::assertSame(0, Stock::query()->where('product_id', $product->id)->first()->reserved);
        self::assertSame('released', StockReservation::query()->where('order_id', 'order-1')->first()->status);
        self::assertSame(1, OutboxEvent::query()->where('routing_key', 'stock.changed')->count());
    }

    #[Test]
    public function releasing_an_already_released_order_is_a_no_op(): void
    {
        $product = $this->seedProduct();
        $this->setStockRow($product->id, quantity: 10, reserved: 3);
        StockReservation::create([
            'order_id' => 'order-1', 'product_id' => $product->id, 'store_id' => $this->storeId,
            'quantity' => 3, 'status' => 'reserved', 'expires_at' => now()->addMinutes(30),
        ]);

        $this->release->execute('order-1');
        $this->release->execute('order-1');

        self::assertSame(0, Stock::query()->where('product_id', $product->id)->first()->reserved);
        self::assertSame(1, OutboxEvent::query()->where('routing_key', 'stock.changed')->count(), 'The second call must not emit another stock.changed event.');
    }

    #[Test]
    public function it_creates_a_stock_row_when_none_exists(): void
    {
        $product = $this->seedProduct();

        $dto = $this->setStock->execute(new SetStockDto($this->storeId, $product->id, 20));

        self::assertSame(20, $dto->quantity);
        self::assertSame(0, $dto->reserved);
    }

    #[Test]
    public function set_stock_overwrites_quantity_without_touching_reserved(): void
    {
        $product = $this->seedProduct();
        $this->setStockRow($product->id, quantity: 10, reserved: 4);

        $dto = $this->setStock->execute(new SetStockDto($this->storeId, $product->id, 50));

        self::assertSame(50, $dto->quantity);
        self::assertSame(4, $dto->reserved);
    }

    #[Test]
    public function set_stock_rejects_an_unknown_product(): void
    {
        $this->expectException(ProductNotFoundException::class);

        $this->setStock->execute(new SetStockDto($this->storeId, 999_999, 10));
    }

    private function seedProduct(?int $storeId = null, ?int $categoryId = null): Product
    {
        return Product::create([
            'store_id' => $storeId ?? $this->storeId,
            'category_id' => $categoryId ?? $this->categoryId,
            'sku' => 'SKU-' . bin2hex(random_bytes(4)),
            'slug' => 'slug-' . bin2hex(random_bytes(4)),
            'name' => 'Product',
            'price_minor' => 1000,
            'currency' => 'USD',
            'status' => 'active',
        ]);
    }

    private function setStockRow(int $productId, int $quantity, int $reserved, ?int $storeId = null): void
    {
        Stock::query()->where('product_id', $productId)->delete();
        Stock::create(['product_id' => $productId, 'store_id' => $storeId ?? $this->storeId, 'quantity' => $quantity, 'reserved' => $reserved]);
    }
}
