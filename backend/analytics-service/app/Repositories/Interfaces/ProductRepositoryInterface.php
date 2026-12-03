<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Ingest\OrderItemsDto;
use App\Dto\Ingest\ProductNameDto;
use App\Dto\Ingest\StockLevelDto;
use App\Dto\Report\SalesWindowDto;
use App\Dto\Report\TopQueriesDto;
use App\Dto\Report\ReportPeriodDto;

interface ProductRepositoryInterface
{
    public function saveOrderItems(OrderItemsDto $items): void;

    public function saveStock(StockLevelDto $stock): void;

    public function saveName(ProductNameDto $product): void;

    public function topSellers(ReportPeriodDto $period, int $limit): array;

    public function runningOut(SalesWindowDto $window): array;
}
