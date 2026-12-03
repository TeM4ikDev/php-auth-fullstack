<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Dto\Delivery\AdvanceDeliveryDto;
use App\Dto\Delivery\ManualDeliveryDto;
use App\Enums\OrderStage;
use App\Http\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

final class AdvanceDeliveryRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'stage' => ['sometimes', 'nullable', Rule::enum(OrderStage::class)],
            'note' => ['sometimes', 'nullable', 'string', 'max:300'],
            'trackingNumber' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/'],
        ];
    }

    public function toDto(string $orderId): ManualDeliveryDto
    {
        return new ManualDeliveryDto($this->actor(), new AdvanceDeliveryDto(
            $orderId,
            $this->filled('stage') ? OrderStage::from($this->string('stage')->toString()) : null,
            $this->filled('note') ? $this->string('note')->toString() : null,
            $this->filled('trackingNumber') ? $this->string('trackingNumber')->toString() : null,
        ));
    }
}
