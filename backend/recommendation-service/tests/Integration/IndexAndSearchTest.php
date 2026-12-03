<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Dto\Chat\ChatFiltersDto;
use App\Dto\Product\ProductSearchDto;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use App\Services\Embedding\EmbeddingClientInterface;
use App\Services\Indexing\EmbedPendingService;
use App\Services\Messaging\ConsumedMessageHandler;
use App\Services\Messaging\RetryPublisherInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class IndexAndSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if ((string) getenv('TEST_DB_HOST') === '') {
            self::markTestSkipped('Set TEST_DB_HOST to run the pgvector tests.');
        }

        parent::setUp();
    }

    protected function beforeRefreshingDatabase(): void
    {
        config()->set('database.connections.pgsql.host', getenv('TEST_DB_HOST'));
        config()->set('database.connections.pgsql.port', getenv('TEST_DB_PORT') ?: '5432');
        config()->set('database.connections.pgsql.database', getenv('TEST_DB_DATABASE') ?: 'recommendations_test');
        config()->set('database.connections.pgsql.username', getenv('TEST_DB_USERNAME') ?: 'recommendations');
        config()->set('database.connections.pgsql.password', getenv('TEST_DB_PASSWORD'));
    }

    #[Test]
    public function catalog_events_build_an_index_that_respects_store_stock_price_and_deletion(): void
    {
        $this->mock(RetryPublisherInterface::class, static function (MockInterface $mock): void {
            $mock->shouldNotReceive('scheduleRetry');
            $mock->shouldNotReceive('sendToDlq');
        });
        $this->app->instance(EmbeddingClientInterface::class, new FakeEmbeddingClient);

        $this->consume('store.updated', ['id' => 1, 'status' => 'active'], 1);
        $this->consume('category.created', ['id' => 5, 'storeId' => 1, 'parentId' => null, 'name' => 'Furniture'], 2);
        $this->consume('product.created', $this->product(10, 1, 'Sofa', 40000), 3);
        $this->consume('product.created', $this->product(11, 1, 'Lamp', 90000), 4);
        $this->consume('product.created', $this->product(12, 2, 'Sofa of another store', 40000), 5);
        $this->consume('product.created', $this->product(13, 1, 'Sold out sofa', 40000), 6);
        $this->consume('stock.changed', ['productId' => 10, 'storeId' => 1, 'available' => 3], 7);
        $this->consume('stock.changed', ['productId' => 11, 'storeId' => 1, 'available' => 3], 8);
        $this->consume('stock.changed', ['productId' => 13, 'storeId' => 1, 'available' => 0], 9);

        self::assertSame(4, $this->app->make(EmbedPendingService::class)->execute());
        self::assertSame([10, 11], $this->search(null));
        self::assertSame([10], $this->search(50000));

        $this->consume('product.deleted', ['id' => 10, 'storeId' => 1], 10);
        $this->consume('product.updated', $this->product(10, 1, 'Sofa', 40000), 11);

        self::assertSame([11], $this->search(null));
    }

    private function search(?int $maxPriceMinor): array
    {
        $found = $this->app->make(ProductDocumentRepositoryInterface::class)->search(new ProductSearchDto(
            1,
            (new FakeEmbeddingClient)->embedQuery('Sofa'),
            new ChatFiltersDto(null, $maxPriceMinor, true),
            10,
        ));

        $ids = array_map(static fn ($product): int => $product->card->id, $found);
        sort($ids);

        return $ids;
    }

    private function product(int $id, int $storeId, string $name, int $priceMinor): array
    {
        return [
            'id' => $id, 'storeId' => $storeId, 'categoryId' => 5, 'name' => $name, 'slug' => "product-{$id}",
            'description' => '', 'priceMinor' => $priceMinor, 'currency' => 'USD', 'status' => 'active',
            'filterableAttributes' => [], 'images' => [],
        ];
    }

    private function consume(string $type, array $payload, int $second): void
    {
        $body = json_encode([
            'eventId' => sprintf('00000000-0000-4000-8000-%012d', $second),
            'type' => $type,
            'occurredAt' => sprintf('2026-12-03 10:00:%02d.000001+00', $second),
            'version' => 1,
            'payload' => $payload,
        ], JSON_THROW_ON_ERROR);

        self::assertNull($this->app->make(ConsumedMessageHandler::class)->handle($body, []));
    }
}
