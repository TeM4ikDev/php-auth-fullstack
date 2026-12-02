<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Dto\Order\CreateOrderDto;
use App\Dto\Order\OrderLineDto;
use App\Http\Requests\AuthenticatedRequest;

final class CreateOrderRequest extends AuthenticatedRequest
{
    private const MAX_LINES = 50;

    private const MAX_QUANTITY = 100;

    public function rules(): array
    {
        return [
            'idempotencyKey' => ['required', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINES],
            'items.*.productId' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    public function toDto(): CreateOrderDto
    {
        return new CreateOrderDto(
            $this->actor(),
            (string) $this->validated('idempotencyKey'),
            array_values(array_map(
                static fn (array $item): OrderLineDto => new OrderLineDto((int) $item['productId'], (int) $item['quantity']),
                (array) $this->validated('items'),
            )),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['idempotencyKey' => $this->header('Idempotency-Key')]);
    }
}
