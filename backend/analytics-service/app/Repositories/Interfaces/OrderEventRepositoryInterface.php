<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Ingest\OrderEventDto;
use App\Dto\Report\DeliverySpeedDto;
use App\Dto\Report\FunnelDto;
use App\Dto\Report\ReportPeriodDto;

interface OrderEventRepositoryInterface
{
    public function save(OrderEventDto $event): void;

    public function countByPeriodAndType(ReportPeriodDto $period): array;

    public function revenueByPeriod(ReportPeriodDto $period): array;

    public function funnel(ReportPeriodDto $period): FunnelDto;

    public function deliverySpeed(ReportPeriodDto $period): DeliverySpeedDto;
}
