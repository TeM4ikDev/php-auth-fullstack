<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Dto\Outbox\OutboxEventDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;

final class RepublishProductsService
{
    private const BATCH_SIZE = 200;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly OutboxRepositoryInterface $outbox,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function execute(): int
    {
        $total = 0;
        $afterId = 0;

        while (($batch = $this->products->getBatchAfterId($afterId, self::BATCH_SIZE)) !== []) {
            $this->transactionManager->transaction(function () use ($batch): void {
                foreach ($batch as $product) {
                    $this->outbox->record(OutboxEventDto::productUpdated($product));
                }
            });

            $total += count($batch);
            $afterId = $batch[array_key_last($batch)]->id;
        }

        return $total;
    }
}
