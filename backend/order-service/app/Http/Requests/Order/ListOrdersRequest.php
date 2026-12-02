<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Dto\Order\OrderFiltersDto;
use App\Enums\OrderStatus;
use App\Http\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

final class ListOrdersRequest extends AuthenticatedRequest
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::enum(OrderStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    public function toDto(): OrderFiltersDto
    {
        $status = $this->validated('status');

        return new OrderFiltersDto(
            userId: null,
            status: $status !== null ? OrderStatus::from((string) $status) : null,
            page: (int) ($this->validated('page') ?? 1),
            perPage: (int) ($this->validated('perPage') ?? self::DEFAULT_PER_PAGE),
        );
    }
}
