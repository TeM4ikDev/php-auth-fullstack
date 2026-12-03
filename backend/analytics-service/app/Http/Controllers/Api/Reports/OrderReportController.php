<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Reports;

use App\Http\Requests\ReportRequest;
use App\Http\Resources\Report\OrderReportResource;
use App\Services\Report\OrderReportService;

final class OrderReportController
{
    public function __construct(private readonly OrderReportService $service) {}

    public function __invoke(ReportRequest $request): OrderReportResource
    {
        return new OrderReportResource($this->service->execute($request->toPeriod()));
    }
}
