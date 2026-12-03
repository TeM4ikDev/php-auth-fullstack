<?php

declare(strict_types=1);

namespace App\Http\Resources\Report;

use App\Dto\Report\OrderReportResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $report = $this->resource;
        assert($report instanceof OrderReportResponseDto);

        return [
            'from' => $report->period->from->format('Y-m-d'),
            'to' => $report->period->to->format('Y-m-d'),
            'interval' => $report->period->interval->value,
            'funnel' => $report->funnel,
            'conversion' => $report->conversion,
            'revenue' => $report->revenue,
            'series' => $report->series,
            'delivery' => $report->delivery,
        ];
    }
}
