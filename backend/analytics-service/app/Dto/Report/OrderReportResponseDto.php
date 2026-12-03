<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class OrderReportResponseDto
{
    public function __construct(
        public ReportPeriodDto $period,
        public FunnelDto $funnel,
        public ConversionResponseDto $conversion,
        public array $revenue,
        public array $series,
        public DeliverySpeedDto $delivery,
    ) {}
}
