<?php

declare(strict_types=1);

namespace App\Http\Resources\Report;

use App\Dto\Report\ProductReportResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $report = $this->resource;
        assert($report instanceof ProductReportResponseDto);

        return [
            'from' => $report->period->from->format('Y-m-d'),
            'to' => $report->period->to->format('Y-m-d'),
            'topProducts' => $report->topProducts,
            'salesWindowDays' => $report->salesWindowDays,
            'runningOut' => $report->runningOut,
        ];
    }
}
