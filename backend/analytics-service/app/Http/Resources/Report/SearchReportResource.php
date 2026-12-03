<?php

declare(strict_types=1);

namespace App\Http\Resources\Report;

use App\Dto\Report\SearchReportResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SearchReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $report = $this->resource;
        assert($report instanceof SearchReportResponseDto);

        return [
            'from' => $report->period->from->format('Y-m-d'),
            'to' => $report->period->to->format('Y-m-d'),
            'interval' => $report->period->interval->value,
            'searches' => $report->searches,
            'withoutResults' => $report->withoutResults,
            'withoutResultsShare' => $report->withoutResultsShare,
            'series' => $report->series,
            'topQueries' => $report->topQueries,
            'queriesWithoutResults' => $report->queriesWithoutResults,
        ];
    }
}
