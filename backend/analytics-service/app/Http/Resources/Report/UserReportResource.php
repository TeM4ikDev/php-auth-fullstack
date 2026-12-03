<?php

declare(strict_types=1);

namespace App\Http\Resources\Report;

use App\Dto\Report\UserReportResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $report = $this->resource;
        assert($report instanceof UserReportResponseDto);

        return [
            'from' => $report->period->from->format('Y-m-d'),
            'to' => $report->period->to->format('Y-m-d'),
            'interval' => $report->period->interval->value,
            'registrations' => $report->registrations,
            'usersTotal' => $report->usersTotal,
            'series' => $report->series,
        ];
    }
}
