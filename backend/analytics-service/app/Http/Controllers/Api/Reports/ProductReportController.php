<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Reports;

use App\Http\Requests\ReportRequest;
use App\Http\Resources\Report\ProductReportResource;
use App\Services\Report\ProductReportService;

final class ProductReportController
{
    public function __construct(private readonly ProductReportService $service) {}

    public function __invoke(ReportRequest $request): ProductReportResource
    {
        return new ProductReportResource($this->service->execute($request->toSearchQuery()));
    }
}
