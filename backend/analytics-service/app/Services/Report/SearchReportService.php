<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Dto\Report\SearchCountDto;
use App\Dto\Report\SearchReportQueryDto;
use App\Dto\Report\SearchReportResponseDto;
use App\Dto\Report\TopQueriesDto;
use App\Repositories\Interfaces\SearchQueryRepositoryInterface;

final class SearchReportService
{
    private const RATIO_PRECISION = 4;

    public function __construct(
        private readonly SearchQueryRepositoryInterface $searches,
        private readonly PeriodBuckets $buckets,
    ) {}

    public function execute(SearchReportQueryDto $query): SearchReportResponseDto
    {
        $keys = $this->buckets->keys($query->period);
        $counts = [];

        foreach ($this->searches->countByPeriod($query->period) as $row) {
            $counts[$row->period] = $row;
        }

        $series = array_map(
            static fn (string $key): SearchCountDto => $counts[$key] ?? new SearchCountDto($key, 0, 0),
            $keys,
        );

        $total = array_sum(array_column($series, 'searches'));
        $empty = array_sum(array_column($series, 'withoutResults'));

        return new SearchReportResponseDto(
            $query->period,
            $total,
            $empty,
            $total === 0 ? null : round($empty / $total, self::RATIO_PRECISION),
            $series,
            $this->searches->topQueries(new TopQueriesDto($query->period, $query->limit, false)),
            $this->searches->topQueries(new TopQueriesDto($query->period, $query->limit, true)),
        );
    }
}
