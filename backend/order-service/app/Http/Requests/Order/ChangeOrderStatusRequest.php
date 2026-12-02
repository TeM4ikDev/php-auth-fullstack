<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Dto\Order\ChangeOrderStatusDto;
use App\Enums\OrderStatus;
use App\Http\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

final class ChangeOrderStatusRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([OrderStatus::Shipped->value, OrderStatus::Completed->value])],
        ];
    }

    public function toDto(string $orderId): ChangeOrderStatusDto
    {
        return new ChangeOrderStatusDto($this->actor(), $orderId, OrderStatus::from((string) $this->validated('status')));
    }
}
