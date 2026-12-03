<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Reports;

use App\Http\Requests\ReportRequest;
use App\Http\Resources\Report\UserReportResource;
use App\Services\Report\UserReportService;

final class UserReportController
{
    public function __construct(private readonly UserReportService $service) {}

    public function __invoke(ReportRequest $request): UserReportResource
    {
        return new UserReportResource($this->service->execute($request->toPeriod()));
    }
}
