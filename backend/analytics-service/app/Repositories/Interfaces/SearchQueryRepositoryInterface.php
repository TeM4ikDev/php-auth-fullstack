<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Ingest\SearchQueryDto;
use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\TopQueriesDto;

interface SearchQueryRepositoryInterface
{
    public function save(SearchQueryDto $search): void;

    public function countByPeriod(ReportPeriodDto $period): array;

    public function topQueries(TopQueriesDto $query): array;
}
