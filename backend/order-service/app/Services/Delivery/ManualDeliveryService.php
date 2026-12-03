<?php

declare(strict_types=1);

namespace App\Services\Delivery;

use App\Dto\Delivery\ManualDeliveryDto;
use App\Dto\Order\OrderResponseDto;
use App\Services\Order\OrderAccessPolicy;

final class ManualDeliveryService
{
    public function __construct(
        private readonly OrderAccessPolicy $policy,
        private readonly AdvanceDeliveryService $delivery,
    ) {}

    public function execute(ManualDeliveryDto $data): OrderResponseDto
    {
        $this->policy->assertCanChangeStatus($data->actor);

        return $this->policy->present($data->actor, $this->delivery->execute($data->advance));
    }
}
