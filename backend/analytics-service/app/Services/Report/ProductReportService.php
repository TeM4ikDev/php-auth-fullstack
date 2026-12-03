<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Dto\Report\ProductReportResponseDto;
use App\Dto\Report\SalesWindowDto;
use App\Dto\Report\SearchReportQueryDto;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use DateTimeImmutable;

final class ProductReportService
{
    private const SALES_WINDOW_DAYS = 30;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly PeriodBuckets $buckets,
    ) {}

    public function execute(SearchReportQueryDto $query): ProductReportResponseDto
    {
        $this->buckets->keys($query->period);
        $since = new DateTimeImmutable('-'.self::SALES_WINDOW_DAYS.' days');

        return new ProductReportResponseDto(
            $query->period,
            $this->products->topSellers($query->period, $query->limit),
            self::SALES_WINDOW_DAYS,
            $this->products->runningOut(new SalesWindowDto($since, self::SALES_WINDOW_DAYS, $query->limit)),
        );
    }
}
