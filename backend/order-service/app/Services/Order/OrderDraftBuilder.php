<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Order\CreateOrderDto;
use App\Dto\Order\NewOrderDto;
use App\Dto\Order\NewOrderItemDto;
use App\Dto\Order\OrderLineDto;
use App\Dto\Product\ProductSnapshotResponseDto;
use App\Enums\ProductStatus;
use App\Exceptions\MixedCurrenciesException;
use App\Exceptions\MixedStoresException;
use App\Exceptions\ProductUnavailableException;
use App\Exceptions\StoreClosedException;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;
use App\Repositories\Interfaces\StoreSnapshotRepositoryInterface;

final class OrderDraftBuilder
{
    public function __construct(
        private readonly ProductSnapshotRepositoryInterface $products,
        private readonly StoreSnapshotRepositoryInterface $stores,
    ) {}

    public function build(CreateOrderDto $data): NewOrderDto
    {
        $products = $this->products->getByIds(
            array_map(static fn (OrderLineDto $line): int => $line->productId, $data->lines),
        );
        $ordered = array_map(fn (OrderLineDto $line): ProductSnapshotResponseDto => $this->available($products, $line), $data->lines);

        $this->assertSingleStoreAndCurrency($ordered);

        if ($this->stores->isClosed($ordered[0]->storeId)) {
            throw new StoreClosedException;
        }

        return new NewOrderDto(
            $data->customer,
            $ordered[0]->storeId,
            $ordered[0]->currency,
            $data->idempotencyKey,
            array_map(
                static fn (OrderLineDto $line, ProductSnapshotResponseDto $product): NewOrderItemDto => new NewOrderItemDto(
                    $line->productId,
                    $product->name,
                    $product->priceMinor,
                    $line->quantity,
                ),
                $data->lines,
                $ordered,
            ),
        );
    }

    private function available(array $products, OrderLineDto $line): ProductSnapshotResponseDto
    {
        $product = $products[$line->productId] ?? null;

        if ($product === null || $product->status !== ProductStatus::Active->value) {
            throw new ProductUnavailableException($line->productId);
        }

        return $product;
    }

    private function assertSingleStoreAndCurrency(array $products): void
    {
        foreach ($products as $product) {
            if ($product->storeId !== $products[0]->storeId) {
                throw new MixedStoresException;
            }

            if ($product->currency !== $products[0]->currency) {
                throw new MixedCurrenciesException;
            }
        }
    }
}
