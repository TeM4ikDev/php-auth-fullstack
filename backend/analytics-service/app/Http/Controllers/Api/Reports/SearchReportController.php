<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Reports;

use App\Http\Requests\ReportRequest;
use App\Http\Resources\Report\SearchReportResource;
use App\Services\Report\SearchReportService;

final class SearchReportController
{
    public function __construct(private readonly SearchReportService $service) {}

    public function __invoke(ReportRequest $request): SearchReportResource
    {
        return new SearchReportResource($this->service->execute($request->toSearchQuery()));
    }
}
