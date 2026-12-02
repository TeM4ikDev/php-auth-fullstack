<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Dto\Order\OrderRequestDto;
use App\Http\Requests\AuthenticatedRequest;

final class OrderRequest extends AuthenticatedRequest
{
    public function toDto(string $orderId): OrderRequestDto
    {
        return new OrderRequestDto($this->actor(), $orderId);
    }
}
