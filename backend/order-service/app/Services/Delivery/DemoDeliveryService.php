<?php

declare(strict_types=1);

namespace App\Services\Delivery;

use App\Dto\Delivery\AdvanceDeliveryDto;
use App\Exceptions\EntityConflictException;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Config\DemoDeliveryConfig;
use DateTimeImmutable;

final class DemoDeliveryService
{
    private const BATCH_LIMIT = 50;

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly AdvanceDeliveryService $delivery,
        private readonly DemoDeliveryConfig $config,
    ) {}

    public function execute(): int
    {
        if (! $this->config->enabled) {
            return 0;
        }

        $idleSince = new DateTimeImmutable("-{$this->config->stageSeconds} seconds");
        $advanced = 0;

        foreach ($this->orders->getDueDeliveryIds($idleSince, self::BATCH_LIMIT) as $orderId) {
            try {
                $this->delivery->execute(new AdvanceDeliveryDto($orderId));
                $advanced++;
            } catch (EntityConflictException) {
                continue;
            }
        }

        return $advanced;
    }
}
