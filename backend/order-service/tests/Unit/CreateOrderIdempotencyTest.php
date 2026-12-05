<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Auth\ActorDto;
use App\Dto\Order\CreateOrderDto;
use App\Dto\Order\OrderLineDto;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\ProductUnavailableException;
use App\Exceptions\RequestInProgressException;
use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;
use App\Repositories\Interfaces\StoreSnapshotRepositoryInterface;
use App\Services\Order\CreateOrderService;
use App\Services\Order\OrderAccessPolicy;
use App\Services\Order\OrderDraftBuilder;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;

final class CreateOrderIdempotencyTest extends UnitTestCase
{
    private MockInterface $keys;

    protected function setUp(): void
    {
        parent::setUp();

        $this->keys = Mockery::mock(IdempotencyKeyRepositoryInterface::class);
    }

    #[Test]
    public function a_repeated_request_returns_the_first_order_without_creating_another(): void
    {
        $this->keys->shouldReceive('claim')->andReturnFalse();
        $this->keys->shouldReceive('getOrderId')->andReturn('order-1');
        $this->orders->shouldReceive('getById')->with('order-1')->andReturn($this->order(OrderStatus::Created));
        $this->orders->shouldNotReceive('create');

        self::assertSame('order-1', $this->service()->execute($this->request())->id);
        self::assertSame([], $this->events);
    }

    #[Test]
    public function a_request_that_arrives_while_the_first_one_runs_is_refused(): void
    {
        $this->keys->shouldReceive('claim')->andReturnFalse();
        $this->keys->shouldReceive('getOrderId')->andReturnNull();
        $this->orders->shouldReceive('findByIdempotencyKey')->andReturnNull();

        $this->expectException(RequestInProgressException::class);

        $this->service()->execute($this->request());
    }

    #[Test]
    public function a_failed_attempt_frees_its_key(): void
    {
        $this->keys->shouldReceive('claim')->andReturnTrue();
        $this->keys->shouldReceive('forget')->once()->with(7, 'key-1');
        $this->keys->shouldNotReceive('remember');
        $this->orders->shouldReceive('findByIdempotencyKey')->andReturnNull();

        $this->expectException(ProductUnavailableException::class);

        $this->service()->execute($this->request());
    }

    private function service(): CreateOrderService
    {
        $products = Mockery::mock(ProductSnapshotRepositoryInterface::class);
        $products->shouldReceive('getByIds')->andReturn([]);

        return new CreateOrderService(
            $this->orders,
            $this->keys,
            $this->outbox(),
            $this->history(),
            $this->transactions(),
            new OrderDraftBuilder($products, Mockery::mock(StoreSnapshotRepositoryInterface::class)),
            new OrderAccessPolicy,
        );
    }

    private function request(): CreateOrderDto
    {
        return new CreateOrderDto(new ActorDto(7, 'buyer@example.com', UserRole::Customer), 'key-1', [new OrderLineDto(1, 1)]);
    }
}
