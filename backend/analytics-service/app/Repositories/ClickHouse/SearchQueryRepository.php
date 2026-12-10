<?php

declare(strict_types=1);

namespace App\Repositories\ClickHouse;

use App\Dto\Ingest\SearchQueryDto;
use App\Dto\Report\QueryStatDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\SearchCountDto;
use App\Dto\Report\TopQueriesDto;
use App\Infrastructure\ClickHouse\ClickHouseClient;
use App\Repositories\Interfaces\SearchQueryRepositoryInterface;

final class SearchQueryRepository implements SearchQueryRepositoryInterface
{
    private const TABLE = 'search_queries';

    public function __construct(private readonly ClickHouseClient $client) {}

    public function save(SearchQueryDto $search): void
    {
        $this->client->insert(self::TABLE, [
            'event_id' => $search->eventId,
            'query' => $search->query,
            'store_id' => $search->storeId,
            'filtered' => (int) $search->filtered,
            'results' => $search->results,
            'occurred_at' => $this->client->formatMoment($search->occurredAt),
        ]);
    }

    public function countByPeriod(ReportPeriodDto $period): array
    {
        $bucket = $this->client->bucket($period->interval);

        $rows = $this->client->select(
            "SELECT {$bucket} AS period, count() AS searches, countIf(results = 0) AS empty_searches FROM search_queries FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             GROUP BY period ORDER BY period",
            $this->client->rangeParameters($period),
        );

        return array_map(
            static fn (array $row): SearchCountDto => new SearchCountDto(
                (string) $row['period'],
                (int) $row['searches'],
                (int) $row['empty_searches'],
            ),
            $rows,
        );
    }

    public function topQueries(TopQueriesDto $query): array
    {
        $rows = $this->client->select(
            "SELECT lowerUTF8(trimBoth(query)) AS term, count() AS searches, round(avg(results), 1) AS average_results
             FROM search_queries FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             AND term != '' AND ({only_empty:UInt8} = 0 OR results = 0)
             GROUP BY term ORDER BY searches DESC, term LIMIT {limit:UInt32}",
            $this->client->rangeParameters($query->period) + [
                'only_empty' => (int) $query->onlyWithoutResults,
                'limit' => $query->limit,
            ],
        );

        return array_map(
            static fn (array $row): QueryStatDto => new QueryStatDto(
                (string) $row['term'],
                (int) $row['searches'],
                (float) $row['average_results'],
            ),
            $rows,
        );
    }
}
