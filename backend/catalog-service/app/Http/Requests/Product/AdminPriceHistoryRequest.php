<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\AdminPriceHistoryRequestDto;
use App\Http\Requests\StoreScopedRequest;

final class AdminPriceHistoryRequest extends StoreScopedRequest
{
    private const DEFAULT_DAYS = 90;

    private const MAX_DAYS = 730;

    public function rules(): array
    {
        return [
            'days' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
        ];
    }

    public function toDto(): AdminPriceHistoryRequestDto
    {
        return new AdminPriceHistoryRequestDto(
            storeId: $this->storeId(),
            productId: (int) $this->route('id'),
            days: (int) ($this->validated('days') ?? self::DEFAULT_DAYS),
        );
    }
}
