<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Auth\ActorDto;
use App\Dto\Order\CreateOrderDto;
use App\Dto\Order\OrderLineDto;
use App\Dto\Product\ProductSnapshotResponseDto;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Exceptions\StoreClosedException;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;
use App\Repositories\Interfaces\StoreSnapshotRepositoryInterface;
use App\Services\Order\OrderDraftBuilder;
use DateTimeImmutable;
use Mockery;
use PHPUnit\Framework\Attributes\Test;

final class OrderDraftBuilderTest extends UnitTestCase
{
    #[Test]
    public function a_closed_store_takes_no_orders(): void
    {
        $products = Mockery::mock(ProductSnapshotRepositoryInterface::class);
        $products->shouldReceive('getByIds')->andReturn([
            1 => new ProductSnapshotResponseDto(1, 3, 'Sofa', 1000, 'USD', ProductStatus::Active->value, new DateTimeImmutable),
        ]);
        $stores = Mockery::mock(StoreSnapshotRepositoryInterface::class);
        $stores->shouldReceive('isClosed')->with(3)->andReturnTrue();

        $this->expectException(StoreClosedException::class);

        (new OrderDraftBuilder($products, $stores))->build(
            new CreateOrderDto(new ActorDto(7, 'buyer@example.com', UserRole::Customer), 'key', [new OrderLineDto(1, 1)]),
        );
    }
}
